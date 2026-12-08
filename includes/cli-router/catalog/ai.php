<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'ai check' => array(
        'command' => 'ai check',
        'fields' => null,
        'hook' => 'after_wp_load',
        'longdesc' => '## OPTIONS

<prompt>
: The prompt to check.

[--type=<type>]
: Type to check.
---
options:
  - text
  - image
---

## EXAMPLES

    # Check if text generation is supported
    $ wp ai check "Write a poem"

    # Check if image generation is supported
    $ wp ai check "A sunset" --type=image',
        'name' => 'check',
        'params' => array(
            array(
                'name' => 'prompt',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Type to check.',
                'name' => 'type',
                'optional' => true,
                'options' => array(
                    'text',
                    'image',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Checks if a prompt is supported for generation.',
        'synopsis' => '<prompt> [--type=<type>]',
    ),
    'ai generate' => array(
        'command' => 'ai generate',
        'fields' => null,
        'hook' => 'after_wp_load',
        'longdesc' => '## OPTIONS

<type>
: Type of content to generate.
---
options:
  - text
  - image
---

<prompt>
: The prompt to send to the AI.

[--model=<models>]
: Comma-separated list of models in order of preference. Format: "provider,model" (e.g., "openai,gpt-4" or "openai,gpt-4,anthropic,claude-3").

[--provider=<provider>]
: Specific AI provider to use (e.g., "openai", "anthropic", "google").

[--temperature=<temperature>]
: Temperature for generation, typically between 0.0 and 1.0. Lower is more deterministic.

[--top-p=<top-p>]
: Top-p (nucleus sampling) parameter. Value between 0.0 and 1.0.

[--top-k=<top-k>]
: Top-k sampling parameter. Positive integer.

[--max-tokens=<tokens>]
: Maximum number of tokens to generate.

[--system-instruction=<instruction>]
: System instruction to guide the AI\'s behavior.

[--image=<image>]
: An image to use as input for text or image generation. Can be a local file path, a URL, a data URI, or a WordPress attachment ID.

[--destination-file=<file>]
: For image generation, path to save the generated image.

[--stdout]
: Output the whole image using standard output (incompatible with --destination-file=)

[--format=<format>]
: Output format for text.
---
default: text
options:
  - text
  - json
---

## EXAMPLES

    # Generate text
    $ wp ai generate text "Explain WordPress in one sentence"

    # Generate text with specific settings
    $ wp ai generate text "List 3 WordPress features" --temperature=0.1 --max-tokens=100

    # Generate with top-p and top-k sampling
    $ wp ai generate text "Write a story" --top-p=0.9 --top-k=40

    # Generate with model preferences
    $ wp ai generate text "Write a haiku" --model=openai,gpt-4,anthropic,claude-3

    # Generate with system instruction
    $ wp ai generate text "Explain AI" --system-instruction="Explain as if to a 5-year-old"

    # Generate text from a prompt with an image
    $ wp ai generate text "Describe this image" --image=photo.jpg

    # Generate alt text for an attachment
    $ wp ai generate text "Generate alt text for this image" --image=42

    # Generate text with an image URL
    $ wp ai generate text "What is in this image?" --image=https://example.com/photo.jpg

    # Generate image
    $ wp ai generate image "A minimalist WordPress logo" --destination-file=wp-logo.png',
        'name' => 'generate',
        'params' => array(
            array(
                'name' => 'type',
                'optional' => false,
                'options' => array(
                    'text',
                    'image',
                ),
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'name' => 'prompt',
                'optional' => false,
                'repeating' => false,
                'type' => 'positional',
            ),
            array(
                'desc' => 'Comma-separated list of models in order of preference. Format: "provider,model" (e.g., "openai,gpt-4" or "openai,gpt-4,anthropic,claude-3").',
                'name' => 'model',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Specific AI provider to use (e.g., "openai", "anthropic", "google").',
                'name' => 'provider',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Temperature for generation, typically between 0.0 and 1.0. Lower is more deterministic.',
                'name' => 'temperature',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Top-p (nucleus sampling) parameter. Value between 0.0 and 1.0.',
                'name' => 'top-p',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Top-k sampling parameter. Positive integer.',
                'name' => 'top-k',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'Maximum number of tokens to generate.',
                'name' => 'max-tokens',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'System instruction to guide the AI\'s behavior.',
                'name' => 'system-instruction',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'An image to use as input for text or image generation. Can be a local file path, a URL, a data URI, or a WordPress attachment ID.',
                'name' => 'image',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'desc' => 'For image generation, path to save the generated image.',
                'name' => 'destination-file',
                'optional' => true,
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
            array(
                'name' => 'stdout',
                'optional' => true,
                'repeating' => false,
                'type' => 'flag',
            ),
            array(
                'default' => 'text',
                'desc' => 'Output format for text.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'text',
                    'json',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Generates AI content.',
        'synopsis' => '<type> <prompt> [--model=<models>] [--provider=<provider>] [--temperature=<temperature>] [--top-p=<top-p>] [--top-k=<top-k>] [--max-tokens=<tokens>] [--system-instruction=<instruction>] [--image=<image>] [--destination-file=<file>] [--stdout] [--format=<format>]',
    ),
    'ai is-supported' => array(
        'command' => 'ai is-supported',
        'fields' => null,
        'hook' => 'after_wp_load',
        'longdesc' => 'Exits with code 0 if AI features are supported, or code 1 if they are not.

## EXAMPLES

    # Check if AI is supported
    $ wp ai is-supported
    Success: AI features are supported.',
        'name' => 'is-supported',
        'params' => array(),
        'shortdesc' => 'Checks whether AI features are supported in the current environment.',
        'synopsis' => '',
    ),
    'ai status' => array(
        'command' => 'ai status',
        'fields' => null,
        'hook' => 'after_wp_load',
        'longdesc' => 'Checks the environment and credentials to determine which AI operations
are available. Displays a table showing supported capabilities.

## OPTIONS

[--format=<format>]
: Render output in a particular format.
---
default: table
options:
  - table
  - csv
  - json
  - yaml
---

## EXAMPLES

    # Check AI status
    $ wp ai status
    +------------------+-----------+
    | capability       | supported |
    +------------------+-----------+
    | Text Generation  | Yes       |
    | Image Generation | No        |
    +------------------+-----------+',
        'name' => 'status',
        'params' => array(
            array(
                'default' => 'table',
                'desc' => 'Render output in a particular format.',
                'name' => 'format',
                'optional' => true,
                'options' => array(
                    'table',
                    'csv',
                    'json',
                    'yaml',
                ),
                'repeating' => false,
                'type' => 'assoc',
                'value_optional' => false,
            ),
        ),
        'shortdesc' => 'Checks which AI capabilities are currently supported.',
        'synopsis' => '[--format=<format>]',
    ),
);
