Hashtom Plus - PHP/MySQL starter

Files:
- index.php: original Hashtom Plus interface with Firebase/Google login removed and PHP-backed register/login forms.
- api.php: PHP session authentication, MySQL users table auto-creation, password_hash/password_verify.
- .htaccess: disables directory listing and blocks direct access to documentation/schema files.

Host environment variables required:
DB_HOST, DB_NAME, DB_USERNAME, DB_PASSWORD, DB_PORT
These should be injected by the Wasmer MySQL integration. Never paste database passwords into public files.

Important:
1. Upload/deploy these files to the PHP app root, not to GitHub Pages as a static site.
2. The PHP runtime must have PDO MySQL enabled.
3. Enable HTTPS before real users register.
4. Test account creation, logout, and login before publishing the address.
5. The old app's learning tools and visual layout are preserved from the recovered HTML file. Profile preferences remain browser-local; this package only makes account registration/login server-backed. It does not yet sync all learning progress across devices.
