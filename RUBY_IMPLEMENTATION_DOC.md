# Ruby Implementation Documentation for TRMNL Liquid

This document describes the Ruby implementation of the TRMNL Liquid system found in `ruby_impl/trmnl-liquid-main`.

## Overview

The TRMNL Liquid system extends the standard Liquid template engine with custom filters and a special `{% template %}` tag for defining reusable template blocks within a template.

## Core Components

### 1. `TRMNL::Liquid` (`lib/trmnl/liquid.rb`)
The main entry point. It provides a `new` method that builds a `Liquid::Environment` pre-configured with:
- `TRMNL::Liquid::Filters`: Custom TRMNL filters.
- `TRMNL::Liquid::TemplateTag`: The `{% template %}` tag.
- `TRMNL::Liquid::MemorySystem`: An in-memory file system for storing templates defined by the tag.

### 2. `TemplateTag` (`lib/trmnl/liquid/template_tag.rb`)
- Inherits from `Liquid::Block`.
- Syntax: `{% template [name] %}...{% endtemplate %}`.
- Name must match: `\A[a-zA-Z0-9_/]+\z`.
- **Behavior**:
    - During `parse`, it captures everything until `{% endtemplate %}`.
    - During `render`, it registers the captured body into the `file_system` stored in the context's registers.
    - It returns an empty string, effectively "consuming" the template definition from the output.

### 3. `MemorySystem` (`lib/trmnl/liquid/memory_system.rb`)
- Inherits from `Liquid::BlankFileSystem`.
- Implements `register(name, body)` to store templates in a hash.
- Implements `read_template_file(name)` to retrieve templates.
- This allows the standard `{% render 'name' %}` tag to find templates defined by `{% template name %}`.

### 4. `Filters` (`lib/trmnl/liquid/filters.rb`)
A collection of custom filters. Many have fallbacks if Rails helpers are not available.

| Filter | Description |
| :--- | :--- |
| `append_random(value)` | Appends 4 random hex characters. |
| `days_ago(value, timezone)`| Returns date `value` days ago in `timezone`. |
| `group_by(collection, key)`| Standard group by. |
| `find_by(collection, key, value, fallback)` | Find first object in collection where key == value. |
| `markdown_to_html(markdown)` | Renders Markdown to HTML using `Redcarpet`. |
| `number_with_delimiter` | Formats numbers with delimiters. |
| `number_to_currency` | Formats numbers as currency. |
| `l_word(word, locale)` | Internationalization for specific words. |
| `l_date(value, format, locale)` | Internationalized date formatting. |
| `map_to_i(collection)` | Converts collection elements to integers. |
| `pluralize` | Pluralizes words based on count. |
| `json(value)` | Generates JSON string. |
| `parse_json(value)` | Parses JSON string. |
| `sample(array)` | Returns a random element from an array. |
| `where_exp(input, var, exp)`| Filters a collection based on a Liquid expression (similar to Jekyll). |
| `ordinalize(value, format)` | Formats a date with ordinal day (e.g., 1st, 2nd) using `<<ordinal_day>>` placeholder. |
| `qr_code(data, size, level, view)` | Generates a QR code as SVG using `rqrcode`. |

## Key Logic Patterns

- **Template Registration**: The `{% template %}` tag uses `context.registers[:file_system]` to dynamically add templates that can be used by `{% render %}`.
- **Environment Isolation**: Each `TRMNL::Liquid.new` creates a fresh environment with its own `MemorySystem`.
- **Expression Parsing**: `where_exp` and `parse_condition` use `Liquid::Parser` and `Liquid::Expression` to evaluate dynamic conditions at runtime.
