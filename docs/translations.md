# Translations

The call for papers and the administration can be translated without changing
code or rebuilding. The default public website is in English only.

## Add a language

1. Copy `confharbor/lang/bg.json` to `confharbor/lang/<code>.json`, for example
   `de.json`.
2. Set `_name` to the name of the language, as its speakers write it.
3. Translate the values. The keys are the English strings and must not change.
   Keep placeholders such as `:name` as they are.
4. For form error messages, copy `confharbor/lang/bg/validation.php` to
   `confharbor/lang/<code>/validation.php` and translate it.

The language then appears in the language menu.

`make test` reports strings which are missing from a language file.
