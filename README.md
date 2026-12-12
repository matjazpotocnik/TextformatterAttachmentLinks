# Attachment Links

A ProcessWire textformatter that adds a file type and size to local attachment links in rich text, for example `Course outline (PDF, 167.9 kB)`. It places a decorative file icon before the link, outside the underlined text.

## Requirements

- PHP 8.4 or newer with the DOM extension.
- Font Awesome 4 or compatible styles to display the icons. The file details work without them.

## Setup

1. Place the `TextformatterAttachmentLinks` folder under `site/modules/`.
2. In ProcessWire, go to **Modules > Refresh** and install **Attachment Links**.
3. Go to **Setup > Fields**, edit `body` or another rich-text field, and add **Attachment Links** under **Details > Text Formatters**. Keep any existing formatters.

The formatter runs when content is displayed, so existing pages do not need to be re-saved. It works with links from CKEditor and TinyMCE without requiring an editor file-type class.

## Supported links

Only links to local files managed by this ProcessWire site are enhanced. Both root-relative paths and full URLs on the same origin work, provided the attachment can be resolved and the viewer can access it.

Remote links are left unchanged, even if they end in a known file extension such as `.pdf`. The formatter makes no network requests. Unresolved links and links without text are also left unchanged.

## Styling

Enhanced links get the `attachment-link` class. If your theme already draws file icons with `::before` on links, suppress that icon on enhanced links to avoid duplicates:

```css
a.attachment-link::before { content: none; }
```
