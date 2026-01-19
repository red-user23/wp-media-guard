# Security Policy

## Supported Versions

We release patches for security vulnerabilities for the following versions:

| Version | Supported          |
| ------- | ------------------ |
| 0.1.x   | :white_check_mark: |

## Reporting a Vulnerability

We take the security of WP Media Guard seriously. If you believe you have found a security vulnerability, please report it to us as described below.

### How to Report

**Please do not report security vulnerabilities through public GitHub issues.**

Instead, please report them via email to: **security@example.com**

You should receive a response within 48 hours. If for some reason you do not, please follow up via email to ensure we received your original message.

### What to Include

Please include the following information in your report:

- Type of vulnerability (e.g., XSS, SQL injection, authentication bypass, etc.)
- Full paths of source file(s) related to the vulnerability
- Location of the affected source code (tag/branch/commit or direct URL)
- Step-by-step instructions to reproduce the issue
- Proof-of-concept or exploit code (if possible)
- Impact of the vulnerability, including how an attacker might exploit it

### Our Commitment

- We will acknowledge receipt of your vulnerability report within 48 hours
- We will send you regular updates about our progress
- We will notify you when the vulnerability is fixed
- We will publicly acknowledge your responsible disclosure, if you wish (unless you prefer to remain anonymous)

### Safe Harbor

We support safe harbor for security researchers who:

- Make a good faith effort to avoid privacy violations, destruction of data, and interruption or degradation of our services
- Only interact with accounts you own or with explicit permission of the account holder
- Do not exploit a security issue for any reason (This includes demonstrating additional risk, such as attempted compromise of sensitive company data or probing for additional issues)
- Do not violate any other applicable laws or regulations

## Security Update Process

When we receive a security report:

1. We confirm the vulnerability and determine affected versions
2. We audit code to find similar problems
3. We prepare fixes for all supported versions
4. We release new versions as soon as possible
5. We publicly announce the vulnerability after the fix is released

## Best Practices for Users

To keep your WordPress site secure when using WP Media Guard:

1. Always keep the plugin updated to the latest version
2. Use strong passwords and enable two-factor authentication
3. Keep WordPress core and all other plugins updated
4. Use HTTPS for your website
5. Regular backups of your site
6. Monitor your site for suspicious activity
7. Implement proper file permissions on your server

## Security Features

WP Media Guard includes several security features:

- Input sanitization and validation
- Output escaping to prevent XSS
- Nonce verification for all state-changing actions
- Capability checks for all privileged operations
- SQL injection prevention through WordPress APIs
- Secure file handling

## Contact

For general security questions or concerns, please email: security@example.com

For non-security related issues, please use our GitHub issues page.
