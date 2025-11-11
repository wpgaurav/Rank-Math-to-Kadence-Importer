# Rank Math to Kadence FAQ Importer

A WordPress plugin that converts Rank Math FAQ blocks to Kadence Accordion blocks with FAQ schema enabled.

## Description

This plugin provides a simple and efficient way to migrate your FAQ content from Rank Math's FAQ block to Kadence Blocks' Accordion block while preserving the FAQ schema markup. It offers both bulk conversion and individual post conversion options, making it flexible for sites of any size.

## Features

- **Automatic Scanning**: Scans all posts and custom post types for Rank Math FAQ blocks
- **Bulk Conversion**: Convert all posts with one click
- **Individual Conversion**: Convert posts one by one for more control
- **FAQ Schema Preservation**: Automatically enables FAQ schema in Kadence Accordion blocks
- **User-Friendly Interface**: Clean admin interface with real-time progress tracking
- **Conversion Log**: Detailed log of all conversion activities
- **Safe**: Non-destructive conversion with visual feedback

## Requirements

- WordPress 5.9 or higher
- PHP 7.4 or higher
- [Kadence Blocks](https://wordpress.org/plugins/kadence-blocks/) plugin installed and activated
- Posts with Rank Math FAQ blocks

## Installation

### Via WordPress Admin

1. Download the plugin ZIP file
2. Go to WordPress Admin → Plugins → Add New
3. Click "Upload Plugin" and select the ZIP file
4. Click "Install Now"
5. Activate the plugin

### Manual Installation

1. Download or clone this repository
2. Upload the `rank-math-to-kadence-importer` folder to `/wp-content/plugins/`
3. Activate the plugin through the 'Plugins' menu in WordPress

### Via Git

```bash
cd wp-content/plugins
git clone https://github.com/wpgaurav/Rank-Math-to-Kadence-Importer.git rank-math-to-kadence-importer
```

Then activate the plugin from WordPress admin.

## Usage

### Step 1: Backup Your Database

**Important**: Always backup your database before running any bulk conversion operations.

### Step 2: Access the Plugin

1. Navigate to WordPress Admin → Tools → RM to Kadence FAQ
2. Read the important notes on the admin page

### Step 3: Scan for Posts

1. Click the "Scan Posts" button
2. The plugin will scan all published posts and custom post types
3. Results will show:
   - Post title
   - Post type
   - Number of FAQ blocks found
   - Quick actions

### Step 4: Convert Posts

#### Option A: Bulk Conversion (One-Click)

1. After scanning, click "Convert All Posts" button
2. Confirm the action (you'll be prompted to ensure you have a backup)
3. Wait for the conversion to complete
4. Check the conversion log for details

#### Option B: Individual Conversion

1. After scanning, locate the post you want to convert
2. Click the "Convert" button next to that post
3. The post will be converted immediately
4. Repeat for other posts as needed

### Step 5: Verify the Results

1. Click "Edit Post" to view the converted content
2. Verify that FAQ content is now in Kadence Accordion format
3. Check the frontend to ensure FAQ schema is working

## How It Works

### Block Conversion

The plugin performs the following conversion:

**Rank Math FAQ Block Structure:**
```json
{
  "blockName": "rank-math/faq-block",
  "attrs": {
    "questions": [
      {
        "title": "Question 1",
        "content": "Answer 1"
      }
    ]
  }
}
```

**Converted to Kadence Accordion:**
```json
{
  "blockName": "kadence/accordion",
  "attrs": {
    "faqSchema": true
  },
  "innerBlocks": [
    {
      "blockName": "kadence/pane",
      "innerBlocks": [
        {
          "blockName": "kadence/tab",
          "attrs": {
            "title": ["Question 1"]
          }
        },
        {
          "blockName": "kadence/pane-content",
          "innerBlocks": [
            {
              "blockName": "core/paragraph",
              "innerHTML": "<p>Answer 1</p>"
            }
          ]
        }
      ]
    }
  ]
}
```

### FAQ Schema

The plugin automatically sets `faqSchema: true` in the Kadence Accordion block attributes, which enables proper FAQ schema markup on the frontend.

## Admin Interface

### Main Screen

The plugin adds a page under **Tools → RM to Kadence FAQ** with the following sections:

1. **About This Tool**: Overview and important notes
2. **Scan for Rank Math FAQ Blocks**: Scan button and results display
3. **Conversion Log**: Real-time log of conversion activities

### Post List Display

Each scanned post shows:
- Post title
- Post type (post, page, custom post type)
- Number of FAQ blocks found
- Convert button (individual conversion)
- Edit Post link

### Visual Feedback

- **Scanning**: Animated spinner with "Scanning..." text
- **Converting**: Yellow highlight on post being converted
- **Converted**: Green highlight with checkmark icon
- **Conversion Log**: Timestamped log entries with color coding

## Development

### File Structure

```
rank-math-to-kadence-importer/
├── rank-math-to-kadence-importer.php  # Main plugin file
├── includes/
│   └── admin-page.php                  # Admin page template
├── assets/
│   ├── css/
│   │   └── admin.css                   # Admin styles
│   └── js/
│       └── admin.js                    # Admin JavaScript (AJAX handling)
└── README.md                           # This file
```

### Key Functions

- `scan_for_rankmath_faq()`: Scans all posts for Rank Math FAQ blocks
- `convert_post($post_id)`: Converts a single post
- `convert_blocks_recursive($blocks)`: Recursively processes blocks
- `convert_rankmath_to_kadence($block)`: Converts block structure

### AJAX Actions

- `rmki_scan_posts`: Scan for posts with FAQ blocks
- `rmki_convert_single`: Convert a single post
- `rmki_convert_bulk`: Convert multiple posts in bulk

## Troubleshooting

### No Posts Found

**Problem**: Scan returns no results even though you have Rank Math FAQ blocks.

**Solutions**:
- Ensure posts are published (not drafts)
- Verify Rank Math FAQ blocks are properly saved
- Check that the block name is `rank-math/faq-block`

### Conversion Failed

**Problem**: Conversion fails for specific posts.

**Solutions**:
- Check if the post content is valid
- Ensure you have proper permissions
- Review the conversion log for error details
- Try converting the post individually

### Kadence Blocks Not Working

**Problem**: Converted blocks don't display properly.

**Solutions**:
- Verify Kadence Blocks plugin is installed and activated
- Update Kadence Blocks to the latest version
- Clear your site cache
- Regenerate block CSS in Kadence settings

### FAQ Schema Not Showing

**Problem**: FAQ schema doesn't appear in structured data.

**Solutions**:
- Verify that FAQ schema is enabled in Kadence Blocks settings
- Check the block settings in the editor
- Use Google's Rich Results Test to verify schema
- Ensure the accordion panes are properly structured

## Frequently Asked Questions

### Is this conversion reversible?

The plugin converts blocks from Rank Math to Kadence format. While it doesn't automatically reverse the conversion, you can always restore from a backup.

### Will this affect my SEO?

No. The conversion preserves the FAQ schema markup, so your structured data will remain intact. Google will continue to recognize your FAQ content.

### Can I convert posts multiple times?

The plugin will only convert Rank Math FAQ blocks. If a post has already been converted, running it again won't have any effect (since there are no more Rank Math blocks to convert).

### Does it work with custom post types?

Yes! The plugin scans all public post types, including custom post types.

### What happens to my original Rank Math blocks?

The Rank Math FAQ blocks are replaced with Kadence Accordion blocks. The content is preserved, but the block type changes.

## Support

For issues, questions, or contributions:

- **GitHub Issues**: [Report an issue](https://github.com/wpgaurav/Rank-Math-to-Kadence-Importer/issues)
- **GitHub Repo**: [View source code](https://github.com/wpgaurav/Rank-Math-to-Kadence-Importer)

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## Changelog

### 1.0.0 (2025-11-11)
- Initial release
- Scan functionality for all posts and CPTs
- Individual post conversion
- Bulk conversion (one-click)
- FAQ schema preservation
- Admin interface with real-time feedback
- Conversion logging

## License

This plugin is licensed under the GPL v2 or later.

```
This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.
```

## Credits

Developed by [WPGaurav](https://github.com/wpgaurav)

---

**Note**: Always test on a staging site before using on production, and always maintain regular backups of your WordPress database.
