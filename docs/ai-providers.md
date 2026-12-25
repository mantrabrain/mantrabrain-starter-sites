# AI providers

The AI is optional. It needs the key of a provider, or a WordPress that brings its own AI connection. These come with the
plugin (`src/Ai/Providers`):

| Name | Service |
| --- | --- |
| `wordpress` | The AI connection of WordPress itself, where the site has one |
| `anthropic` | Claude |
| `openai` | OpenAI |
| `google` | Gemini |
| `custom` | Every service that speaks the language of OpenAI: a gateway, or a model on a server of your own |

## Keys

Keys are encrypted with the secret keys of `wp-config.php` before they go into the database, and no screen or answer of
the REST API contains them, only their last four letters. When the secret keys change, the AI keys have to be entered
again. A key can also stand in `wp-config.php`; then nobody can see or change it in the settings:

```
define( 'BLOCKLIFY_AI_KEY_ANTHROPIC', '...' );
```

The name is `BLOCKLIFY_AI_KEY_` and the name of the provider in capitals, with `_` instead of `-`.

## Add a provider

```php
class My_Provider extends Blocklify\Ai\Provider {

	public function label() {
		return 'My service';
	}

	public function key_url() {
		return 'https://example.com/keys';
	}

	public function models() {
		$data = $this->request( 'GET', 'https://api.example.com/models', array( 'authorization' => 'Bearer ' . $this->key() ) );

		return is_wp_error( $data ) ? $data : wp_list_pluck( $data['models'], 'name', 'id' );
	}

	public function ask( $system, $prompt, $schema, $model ) {
		$data = $this->request(
			'POST',
			'https://api.example.com/answer',
			array( 'authorization' => 'Bearer ' . $this->key() ),
			array( 'model' => $model, 'system' => $system, 'prompt' => $prompt, 'schema' => $schema )
		);

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		return array( 'text' => $data['text'], 'in' => $data['tokens_in'], 'out' => $data['tokens_out'] );
	}
}

add_action( 'init', function () {
	blocklify_ai_register_ai_provider( 'my-service', 'My_Provider' );
} );
```

- `models()` gives id => name. It must cost nothing: the settings use it to test the key.
- `ask()` gives `text`, a JSON text that follows `$schema`, and the tokens in and out. If the service cannot follow a
  schema, put it into the instructions; the answer is checked in any case.
- `request()` sends and reads JSON and turns every failure into a sentence the owner understands. `stopped()` does the
  same for an answer that was cut off (`length`) or declined (`refusal`).
- Optional: `default_model()`, `help()`, `needs_key()`, `needs_url()` with `base_url()`, and `is_available()`.

## What happens to an answer

Nothing the AI writes reaches a page unchecked. `Blocklify\Ai\Writer` asks for the content of fields, never for HTML, and
the answer runs through the same cleaning as everything typed into the studio. Names of sections, colours and fonts that do
not exist are dropped. The AI never launches, deletes or publishes anything.

## Limits

Each user may send 60 requests a minute. The owner can set a limit for the month and the roles that may use the AI. Both
are checked by `Blocklify\Ai\Usage` and `Blocklify\Core\Access` before anything is sent.
