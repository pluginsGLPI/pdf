# Change Log

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/)
and this project adheres to [Semantic Versioning](http://semver.org/).

## [4.1.7] - 2026-12-01

### Changed

- Make the plugin compatible with the Content Security Policy

### Fixed

- Fix KB PDF export crash on invalid image and missing categories
- Fix KB images missing from PDF export
- Fix base64 images (e.g. in ticket tasks) corrupted or missing in PDF export
- Display all groups and groups in charge in asset PDF exports
- Fix warning on the Domains tab of PDF exports
- Fix errors when generating a pdf with software license/installation tabs
- Incomplete columns when exporting Users or Groups
- Fix content missing from PDF export when a table contains a large image

### Changed

- Improve PDF generation performance (fewer SQL queries, faster rendering, session released during the export)

## [4.1.6] - 2026-10-06

### Fixed

- Dependencies conflicts with core
- Internal server error when generating appliance asset pdf
- CI: fix Psalm cache directory, declare a unique composer autoloader suffix

## [4.1.5] - 2026-09-01

### Fixed

- Fix PDF Generation involving a Network port with multiple IPs
- Fix PDF export of tabs renamed in GLPI 11
- fix/tcpdf-nested-quotes-crash
- Fix PDF export crash on tickets with tables containing nested-quote styles
- Fix embedded document images in PDF exports
- Fix rich text HTML re-activated after sanitization when exporting embedded images to PDF
- Remove dead webservices hook registration


## [4.1.4] - 2026-07-30

### Fixed

- Fix images display in PDF: Make them display at their original position instead of at the end of the document.
- Fixed approval comments rendering as raw HTML in PDF
- Fixed PDF crash when exporting Problems with linked items lacking serial/inventory fields
- Fixed Change and Problem description exported as a single unstructured text block
- Fixed Change analysis and plan fields rendering as raw HTML in PDF
- Fixed rich text content rendered as visible HTML tags and unformatted text in PDF exports
- Fixed Change approval comments rendering as visible HTML entities in PDF exports
- Fixed Changes linked items showing phantom empty entries for users with broad entity access
- Fix image rendering in Change/Problem descriptions and Problem task PDF exports

## [4.1.3] - 2026-06-24

### Fixed

- Fix image (field : description) in to pdf
- Fix massive action PDF export redirecting to item list instead of generating the PDF

### Added

- PDF export mass action for software installations

## [4.1.2] - 2026-01-08

### Fixed

- Avoids a CSRF check error if print is clicked multiple times
- Fixes some SQL errors during export
- Clean HTML tables to fit PDF page width to avoid overflow
- Fix translation for "Observer"

## [4.1.1] - 2025-10-30

### Fixed

- Fix error message `Unknown '__s' function`

## [4.1.0] - 2025-10-01

### Added

- GLPI 11 compatibility

### Fixed

- Fixed table formatting and border in PDF
- Fixed table cell size in PDF generation

## [4.0.2] - 2025-09-30

- Fix missing images in exported Knowledge Base PDFs
- Enhanced display of HTML content

## [4.0.1] - 2025-03-10

### Added

- Checking the compatibility of the Branding plugin

## [4.0.0] - 2025-03-06

### Added

- New option to use the Branding plugin logo in PDF headers
