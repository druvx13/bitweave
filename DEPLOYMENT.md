# Deployment Guide

This guide describes how to deploy the Spectral Bitweave Cipher to a production environment.

## 1. Server Provisioning

### Operating System
Any Linux distribution (Ubuntu, Debian, CentOS, Alpine) capable of running PHP 8.3+.

### Web Server
Nginx or Apache is recommended.

#### Nginx Configuration Example
```nginx
server {
    listen 80;
    server_name example.com;
    root /var/www/spectral/public;

    index index.php;

    # Security Headers
    add_header X-Frame-Options "DENY";
    add_header X-Content-Type-Options "nosniff";
    add_header Referrer-Policy "strict-origin-when-cross-origin";
    add_header Content-Security-Policy "default-src 'self'; script-src 'self'; style-src 'self' https://cdn.jsdelivr.net; font-src https://cdn.jsdelivr.net; img-src 'self' data:;";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
    }

    # Deny access to hidden files
    location ~ /\. {
        deny all;
    }
}
```

## 2. Installation Steps

1.  **Clone the Repository**
    ```bash
    cd /var/www
    git clone https://github.com/your-org/spectral-bitweave.git spectral
    ```

2.  **Set Permissions**
    Ensure the web server user (e.g., `www-data`) has read access.
    ```bash
    chown -R www-data:www-data /var/www/spectral
    chmod -R 755 /var/www/spectral
    ```

3.  **Verify PHP**
    Check that PHP 8.3 and Sodium are active.
    ```bash
    php -v
    php -m | grep sodium
    ```

## 3. SSL/TLS (HTTPS)

**CRITICAL**: You **must** serve this application over HTTPS.
Since the application handles passwords and sensitive text, plain HTTP exposes users to interception.

Use [Certbot](https://certbot.eff.org/) to obtain a free Let's Encrypt certificate:

```bash
sudo certbot --nginx -d example.com
```

## 4. Post-Deployment Verification

1.  Navigate to `https://example.com`.
2.  Ensure no "PHP Version" or "Sodium" errors appear on the page.
3.  Perform a test Encode/Decode cycle.
4.  Verify that the "Download" feature works in the browser.
