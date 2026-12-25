# PopNote

PopNote is a personal portfolio demo: a secure, framework-free REST API for user authentication and private notifications.

It is designed for websites and mobile applications using JSON requests and responses.

## Technology

- PHP 8.2+
- PostgreSQL 14+
- PDO with prepared statements
- Composer
- PHPUnit 11
- RESTful JSON API
- No application framework

## Current Features

Implemented:

- User registration
- User login
- Password hashing with `password_hash`
- Expiring opaque bearer tokens
- Token revocation on logout
- Authentication middleware
- Current-user profile endpoint
- Profile updates
- Password changes
- Account deactivation
- User-owned notification listing
- Pagination
- Unread filtering
- Unread count
- Mark-one-as-read
- Mark-all-as-read
- Notification deletion
- Restricted CORS
- Central JSON response format
- PHPUnit unit tests

## Installation

### Requirements

Verify PHP and Composer:

```powershell
php -v
composer --version