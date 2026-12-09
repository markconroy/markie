# Advanced usage

This document covers the less obvious capabilities of the OpenAI provider:
streaming, custom endpoints, the audio operations (speech to text and text to
speech) and the reasoning model parameters.

Everything described here reflects what the code actually does; configuration
keys refer to `ai_provider_openai.settings` unless noted otherwise.

## Streaming chat with a custom endpoint

### Custom endpoint

Set the `host` key in `ai_provider_openai.settings` to point the provider at
any OpenAI-compatible API (a proxy, Azure OpenAI, a local vLLM/Ollama server,
etc.):

```yaml
# config/ai_provider_openai.settings.yml
host: 'https://my-openai-compatible-gateway.example.com/v1'
```

The value is applied when the client is built, so it affects every operation
type (chat, embeddings, audio, ...). Leave it empty to use the official OpenAI
API.

### Streaming responses

Streaming is enabled per call on the provider instance:

```php
$provider = \Drupal::service('ai.provider')->createInstance('openai');
$provider->streamedOutput(TRUE);
$output = $provider->chat($input, 'gpt-5.2');

// $output->getNormalized() is an iterator over
// \Drupal\ai\OperationType\Chat\OpenAiTypeStreamedChatMessage chunks.
foreach ($output->getNormalized() as $chunk) {
  // Streamed text deltas, finish reason, and token usage on the last chunk.
}
```

Notes:

- Streaming talks to the OpenAI Responses endpoint and yields an
  `OpenAiResponsesStreamIterator`, which also accumulates token usage.
- When `chat()` is called inside a PHP `Fiber`, the provider automatically
  uses the streamed endpoint and suspends the fiber per chunk — no extra
  configuration is needed.

## Speech to text (Whisper)

The `speech_to_text` operation type (default model `whisper-1`) transcribes
an audio binary via OpenAI's `/audio/transcriptions` endpoint.

```php
use Drupal\ai\OperationType\GenericType\AudioFile;
use Drupal\ai\OperationType\SpeechToText\SpeechToTextInput;

$provider = \Drupal::service('ai.provider')->createInstance('openai');
$provider->setConfiguration([
  'language' => 'en',
  'response_format' => 'verbose_json',
]);

$audio = new AudioFile(file_get_contents('interview.mp3'), 'audio/mpeg', 'interview.mp3');
$output = $provider->speechToText(new SpeechToTextInput($audio), 'whisper-1');
$text = $output->getNormalized();
```

A plain binary string is also accepted instead of a `SpeechToTextInput`
object.

### Configuration

| Key | Default | Notes |
|-----|---------|-------|
| `language` | *(empty)* | ISO-639-1 code of the input audio; improves accuracy and latency. |
| `prompt` | *(empty)* | Optional text to guide style or continue a previous segment; should match the audio language. |
| `response_format` | `json` | One of `text`, `json`, `srt`, `verbose_json`, `vtt`. Use `json` or `verbose_json` — only these return a JSON structure with a `text` key. |
| `temperature` | `0` | Sampling temperature between 0 and 1. |

### Supported input formats and limits

The provider streams the binary to the API unchanged and does not inspect or
transcode it. The Whisper endpoint accepts `mp3`, `mp4`, `mpeg`, `mpga`,
`m4a`, `wav` and `webm` uploads, with an upstream file size limit of 25 MB
per request.

### Timeouts

Transcribing long recordings can exceed the default HTTP timeout. The timeout
for all AI requests (not only audio) is the `request_timeout` key of the AI
module's `ai.settings` configuration (default: 60 seconds):

```yaml
# config/ai.settings.yml
request_timeout: 300
```

## Text to speech

The `text_to_speech` operation type (default model `tts-1-hd`) synthesizes
speech via OpenAI's `/audio/speech` endpoint.

```php
use Drupal\ai\OperationType\TextToSpeech\TextToSpeechInput;

$provider = \Drupal::service('ai.provider')->createInstance('openai');
$provider->setConfiguration([
  'voice' => 'nova',
  'response_format' => 'mp3',
]);

$output = $provider->textToSpeech(new TextToSpeechInput('Once upon a time in London.'), 'tts-1-hd');
$audio_files = $output->getNormalized();
// $audio_files[0] is a \Drupal\ai\OperationType\GenericType\AudioFile.
file_put_contents('speech.mp3', $audio_files[0]->getBinary());
```

### Voices

Eleven voices can be selected with the `voice` configuration key:
`alloy`, `ash`, `ballad`, `coral`, `echo`, `fable`, `nova`, `onyx`, `sage`,
`shimmer` and `verse`.

### Output formats

The `response_format` configuration key accepts `mp3` (default), `opus`,
`aac`, `flac`, `wav` and `pcm`. The requested format is forwarded to the API;
raw `pcm` output skips the audio mime check because it has no detectable
header.

### Troubleshooting

- **"The returned data is not valid audio data."** — The endpoint answered
  with a body that is not audio (for example an error page from a custom
  `host` gateway). Check the endpoint and the API key.
- **Calls rejected before any audio request is made** — Moderation is enabled
  by default and runs on every text-based call, including the TTS input. A
  flagged prompt throws `AiUnsafePromptException`. Disable moderation globally
  with `moderation: false` in `ai_provider_openai.settings`, or per call by
  passing the `skip_moderation` tag:
  `$provider->textToSpeech($input, $model, ['skip_moderation'])`.
- **Rate limits and quota** — "Request too large" and "Too Many Requests"
  API responses surface as `AiRateLimitException`; "You exceeded your current
  quota" surfaces as `AiQuotaException`. Catch these to back off and retry.

## Reasoning model parameters

Models detected as reasoning models (all `gpt-5*` variants and the `o*` series
such as `o1`, `o3`, `o4-mini`) behave differently:

- The sampling parameters `temperature`, `top_p`, `frequency_penalty` and
  `presence_penalty` are removed from the model settings form and are never
  sent, because the API rejects them for these models.
- A `reasoning_effort` select is added to the model settings with the options
  `minimal`, `low`, `medium` (default) and `high`. It constrains how much
  effort the model spends on reasoning and is sent to the Responses endpoint
  as `reasoning.effort`.

The stored `reasoning_effort` value is translated automatically, so existing
configurations keep working when a model is switched to a reasoning variant.
