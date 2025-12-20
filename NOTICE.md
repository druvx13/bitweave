# Third-Party Notices

This project incorporates third-party software and assets.

## Libraries & Extensions

### Libsodium (PHP Extension)
- **Role**: Cryptographic Core
- **License**: ISC License
- **Website**: [https://doc.libsodium.org/](https://doc.libsodium.org/)
- **Note**: This application requires the `sodium` PHP extension, which links against the system's `libsodium` library.

### Font Awesome Free
- **Role**: Icons
- **License**: CC BY 4.0 License (Icons), SIL OFL 1.1 (Fonts), MIT License (Code)
- **Website**: [https://fontawesome.com/](https://fontawesome.com/)
- **Usage**: Loaded via CDN (`cdn.jsdelivr.net`).

### Inter Font
- **Role**: Typography
- **License**: SIL Open Font License 1.1
- **Website**: [https://rsms.me/inter/](https://rsms.me/inter/)
- **Usage**: Referenced as a system font fallback sequence.

## External Resources

The application loads assets from:
- `cdn.jsdelivr.net` (Font Awesome CSS)

Ensure your Content Security Policy (CSP) allows connections to this domain.
