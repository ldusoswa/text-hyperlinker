# Text Hyperlinker WordPress Plugin

A WordPress plugin that automatically hyperlinks text matching your site's categories and tags.

## Description

Text Hyperlinker automatically scans your post content and converts any text that matches your WordPress categories or tags into clickable hyperlinks. This helps improve internal linking and SEO by automatically creating connections between related content.

## Features

- **Automatic Linking**: Automatically converts category and tag names into links
- **No Configuration Required**: Works out of the box
- **SEO Friendly**: Improves internal linking structure
- **Lightweight**: Minimal performance impact

## Installation

1. Upload the `text-hyperlinker.php` file to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. The plugin will automatically start hyperlinking matching text in your posts

## How It Works

The plugin hooks into WordPress's `the_content` filter and:
1. Retrieves all categories and tags from your site
2. Scans post content for matching text
3. Replaces matches with hyperlinked versions pointing to the respective category/tag archive pages

## Example

If you have a category called "Sim Racing" and a post contains the text "Sim Racing", it will automatically be converted to a link pointing to your Sim Racing category archive.

## Technical Details

- **Hook**: Uses WordPress `the_content` filter
- **Taxonomies**: Works with both categories (`category`) and tags (`post_tag`)
- **Version**: 1.0

## Requirements

- WordPress 4.0 or higher
- PHP 5.6 or higher

## Author

Laurence Dusoswa

## License

GPL v2 or later

## Support

For issues or questions, please open an issue on the GitHub repository.
