## Create `composer.json`

```bash
cat <<EOT > composer.json
{
  "name": "sapotter/htmx-dashboard",
  "description": "HTMX Dashboard Example",
  "version": "1.0.0",
  "type": "project",
  "license": "MIT",
  "authors": [
    {
      "name": "Stephen A Potter",
      "email": "sapotter@buffalo.edu"
    }
  ],
  "config": {
    "platform": {
      "php": "8.3.6"
    },
    "platform-check": true,
    "optimize-autoloader": true
  },
}
EOT
```

## Install Twig

```bash
composer require "twig/twig:^3.0"
```

## Folder Structure

```text
dashboard/
├── index.php
├── bootstrap.php          # Twig setup
├── templates/
│   ├── layout.twig
│   ├── header.twig
│   ├── sidebar.twig
│   └── pages/
│       ├── home.twig
│       ├── reports.twig
│       ├── users.twig
│       └── settings.twig
```

## CSRF protection with HTMX

### Create a CSRF Token Helper (PHP)

```bash
cat <<EOT > csrf.php
<?php
// csrf.php

function get_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token(string $token): bool {
    if (empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}
EOT
```

### Update `bootstrap.php` to Pass Token to Twig

```bash
cat <<EOT > bootstrap.php
<?php
// bootstrap.php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/csrf.php';   // ← Add this

session_start();

$loader = new FilesystemLoader(__DIR__ . '/templates');
$twig = new Environment($loader, [
    'cache' => __DIR__ . '/var/cache/twig',
    'debug' => true,
]);

// Make CSRF token available in all templates
$twig->addGlobal('csrf_token', get_csrf_token());

return $twig;
EOT
```

### Add CSRF Token Globally in `layout.twig` (Best Method)

```bash
cat <<EOT > templates/layout.twig
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/htmx.org@2/dist/htmx.min.js"></script>
    
    <!-- Global CSRF Protection for HTMX -->
    <script>
        // Optional: Set default header for all HTMX requests
        htmx.config.globalCsrf = true; // Not needed, we use hx-headers below
    </script>
</head>

{# hx-headers='{"X-CSRFToken": "{{ csrf_token }}"}' is the key line #}
<body hx-headers='{"X-CSRFToken": "{{ csrf_token }}"}' class="bg-gray-950 text-gray-100 flex flex-col">

    {% include 'header.twig' %}

    <div class="flex flex-1 overflow-hidden">
        {% include 'sidebar.twig' with { 'current_page': current_page } %}

        <main id="content-area" class="flex-1 content-area p-8 bg-gray-100 text-gray-900 overflow-y-auto">
            {% include page_content %}
        </main>
    </div>

</body>
</html>
EOT
```

>**NOTE** This automatically adds the CSRF token to every HTMX request (GET, POST, PUT, DELETE, etc.).

>**NOTE SURE** About this automatically added by PhpStorm
>
>```twig
>{% block head %}
><meta name="csrf-token" content="{{ csrf_token }}">
>{% endblock %}
>```

### Server-Side Validation (in your page handlers)

When processing a POST/PUT/DELETE request, validate the token like this:

```php
// Example in a page like pages/save_settings.php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_SERVER['HTTP_X_CSRFTOKEN'] ?? '';   // Note the header name
    
    if (!validate_csrf_token($token)) {
        http_response_code(403);
        echo "CSRF Token validation failed!";
        exit;
    }

    // Safe to process the request...
}
```

### For Traditional Forms (if needed)

f you have regular <form> elements, add a hidden field:

```twig
<form method="post" action="...">
    <input type="hidden" name="csrf_token" value="{{ csrf_token }}">
    <!-- other fields -->
</form>
```

### Summary – Recommended Approach

- Use `hx-headers` on the `<body>` tag → Best for HTMX
- Regenerate the token periodically (e.g., on login)
- Always validate on the server for state-changing requests

## More secure CSRF

### Updated `csrf.php`

```bash <<EOT > csrf.php
<?php
// csrf.php

function generate_csrf_token(): string {
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $token;
    return $token;
}

function get_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        return generate_csrf_token();
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token(string $token): bool {
    if (empty($_SESSION['csrf_token'])) {
        return false;
    }

    $isValid = hash_equals($_SESSION['csrf_token'], $token);

    if ($isValid) {
        // Regenerate token after successful validation (one-time use)
        generate_csrf_token();
    }

    return $isValid;
}
EOT
```

### Update `bootstrap.php`

```bash cat <<EOT > bootstrap.php
<?php
// bootstrap.php

// IMPORTANT: Load Composer autoloader FIRST
require_once __DIR__ . '/vendor/autoload.php';

require_once __DIR__ . '/csrf.php';

session_start();

use Twig\Environment;
use Twig\Loader\FilesystemLoader;

$loader = new FilesystemLoader(__DIR__ . '/templates');

$twig = new Environment($loader, [
    'cache' => __DIR__ . '/var/cache/twig',
    'debug' => true,           // Change to false in production
]);

// Make CSRF token available globally
$twig->addGlobal('csrf_token', get_csrf_token());

return $twig;
EOT
```

### Keep `layout.twig` the same (already good)

```twig
<body 
      hx-headers='{"X-CSRFToken": "{{ csrf_token }}"}' class="bg-gray-950 text-gray-100 flex flex-col">
```

### Server-Side Validation Example

When handling POST, PUT, or DELETE requests:

```php
// Example: pages/process_form.php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $token = $_SERVER['HTTP_X_CSRFTOKEN'] ?? '';
    
    if (!validate_csrf_token($token)) {
        http_response_code(403);
        echo json_encode(['error' => 'Invalid or expired CSRF token']);
        exit;
    }

    // Token has already been regenerated by validate_csrf_token()
    // Process your data safely here...
    echo json_encode(['success' => true, 'message' => 'Action completed']);
}
```
### Example form

```bash
cat <<EOT > templates/pages/example_form.twig
<h2 class="text-3xl font-semibold mb-6">Example Form</h2>

<form hx-post="process_form.php" 
      hx-target="#form-result"
      class="max-w-lg bg-white p-8 rounded-xl shadow-sm">
    
    <div class="mb-6">
        <label class="block text-sm font-medium mb-2">Your Name</label>
        <input type="text" name="name" 
               class="w-full border border-gray-300 rounded-lg px-4 py-3">
    </div>

    <button type="submit"
            class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-lg font-medium">
        Submit
    </button>
</form>

<div id="form-result" class="mt-6"></div>
```

### Security Benefits

- Token is single-use (regenerated after every successful request)
- Reduces the risk of token reuse attacks
- Still very user-friendly (new token is automatically sent in the response headers via HTMX)

## Enhanced CSRF: return new CSRF token after each request

### Update `csrf.php`

```bash <<EOT > csrf.php
<?php
function generate_csrf_token(): string {
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $token;
    return $token;
}

function get_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        return generate_csrf_token();
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token(string $token): bool {
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }

    // Regenerate token after successful validation
    generate_csrf_token();
    return true;
}
EOT
```

### Full Working POST Example with Token Refresh

#### A. Updated `layout.twig` (Add this script)
Add this script inside the `<head>` section of `layout.twig`:

```twig
<script>
    // Automatically update CSRF token after every HTMX response
    document.addEventListener('htmx:afterRequest', function(evt) {
        const newToken = evt.detail.xhr.getResponseHeader('X-New-CSRFToken');
        if (newToken) {
            const body = document.body;
            let headers = JSON.parse(body.getAttribute('hx-headers') || '{}');
            headers['X-CSRFToken'] = newToken;
            body.setAttribute('hx-headers', JSON.stringify(headers));
        }
    });
</script>
```

#### B. Full Example: Form Page (`templates/pages/example_form.twig`)

```twig
<h2 class="text-3xl font-semibold mb-6 text-gray-800">Test Form with CSRF</h2>

<form id="test-form"
      hx-post="process_form.php"
      hx-target="#form-result"
      hx-swap="innerHTML"
      class="max-w-lg bg-white p-8 rounded-xl shadow-sm space-y-6">

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">Your Message</label>
        <textarea name="message" rows="4"
                  class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:border-blue-500"
                  placeholder="Type something..."></textarea>
    </div>

    <button type="submit"
            class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-lg font-medium transition">
        Submit (with CSRF)
    </button>
</form>

<div id="form-result" class="mt-6"></div>
```

#### C. Server-side Handler (`process_form.php`)

```bash
cat <<EOT > process_form.php
<?php
require_once 'bootstrap.php';   // This loads Twig + CSRF

header('Content-Type: text/html');
header('X-New-CSRFToken: ' . get_csrf_token());  // ← Send new token back

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $token = $_SERVER['HTTP_X_CSRFTOKEN'] ?? '';
    
    if (!validate_csrf_token($token)) {
        http_response_code(403);
        echo '<div class="bg-red-100 border border-red-400 text-red-700 px-6 py-4 rounded-lg">
                Invalid or expired security token. Please try again.
              </div>';
        exit;
    }

    // Safe to process data
    $message = htmlspecialchars($_POST['message'] ?? '');

    if (empty($message)) {
        echo '<div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-6 py-4 rounded-lg">
                Please enter a message.
              </div>';
    } else {
        // Simulate processing
        sleep(1); // optional
        
        echo '<div class="bg-green-100 border border-green-400 text-green-700 px-6 py-4 rounded-lg">
                <strong>Success!</strong><br>
                Your message was received: <em>' . $message . '</em><br><br>
                New CSRF token has been automatically updated.
              </div>';
    }
}
EOT
```

### How It Works Now

1. Form is submitted via HTMX → sends the current CSRF token in the header.
2. Server validates token.
3. If valid → regenerates new token.
4. Server sends a new token back in the X-New-CSRFToken header.
5. JavaScript (in layout.twig) automatically updates the hx-headers on <body>.
6. Ready for the next request.


### Final Tips

- Always call session_start() early (in bootstrap.php).
- For production, set 'debug' => false in Twig.
- You can test this by submitting the form multiple times — the token is refreshed each time.

## Problem: clicking on links reproduces the clicked page

### Solution: Create a Fragment Loader

#### 1. Update `index.php`

```bash
cat <<EOT > index.php
<?php
// index.php
$twig = require_once 'bootstrap.php';

$page = $_GET['page'] ?? 'home';
$allowed_pages = ['home', 'reports', 'users', 'settings', 'example_form'];

if (!in_array($page, $allowed_pages)) {
    $page = 'home';
}

// If this is an HTMX request, return ONLY the content fragment
if (isset($_SERVER['HTTP_HX_REQUEST'])) {
    echo $twig->render("pages/{$page}.twig", [
        'current_page' => $page
    ]);
    exit;
}

// Otherwise, render full page (normal browser visit)
echo $twig->render('layout.twig', [
    'current_page' => $page,
    'page_content' => "pages/{$page}.twig"
]);
EOT
```

#### 2. Update Sidebar Links (`templates/sidebar.twig`)

Change all hx-get to point to the same URL but rely on the HTTP_HX_REQUEST check:

```bash
cat <<EOT > templates/sidebar.twig
<aside class="w-72 bg-gray-900 border-r border-gray-700 flex flex-col">
    <div class="p-6">
        <nav class="space-y-1">
            <a href="index.php?page=home" 
               hx-get="index.php?page=home" 
               hx-target="#content-area"
               hx-push-url="true"
               class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg text-gray-300 hover:text-white {% if current_page == 'home' %}sidebar-link-active{% endif %}">
                <span>🏠</span>
                <span>Dashboard Home</span>
            </a>
            
            <a href="index.php?page=reports" 
               hx-get="index.php?page=reports" 
               hx-target="#content-area"
               hx-push-url="true"
               class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg text-gray-300 hover:text-white {% if current_page == 'reports' %}sidebar-link-active{% endif %}">
                <span>📊</span>
                <span>Reports</span>
            </a>
            
            <a href="index.php?page=users" 
               hx-get="index.php?page=users" 
               hx-target="#content-area"
               hx-push-url="true"
               class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg text-gray-300 hover:text-white {% if current_page == 'users' %}sidebar-link-active{% endif %}">
                <span>👥</span>
                <span>Users</span>
            </a>
            
            <a href="index.php?page=settings" 
               hx-get="index.php?page=settings" 
               hx-target="#content-area"
               hx-push-url="true"
               class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg text-gray-300 hover:text-white {% if current_page == 'settings' %}sidebar-link-active{% endif %}">
                <span>⚙️</span>
                <span>Settings</span>
            </a>

            <a href="index.php?page=example_form" 
               hx-get="index.php?page=example_form" 
               hx-target="#content-area"
               hx-push-url="true"
               class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-lg text-gray-300 hover:text-white {% if current_page == 'example_form' %}sidebar-link-active{% endif %}">
                <span>📝</span>
                <span>Test Form (CSRF)</span>
            </a>
        </nav>
    </div>
</aside>
EOT
```

#### 3. Clear Twig Cache (Important!)

```text
var/cache/twig
```

#### How It Works Now

- Normal browser visit → Full layout (layout.twig)
HTMX click → Only content fragment (pages/xxx.twig)
- This is the standard and cleanest way to handle this pattern.

## Add loading indicator

### 1. Update `templates/layout.twig`

```bash
cat <<EOT > templates/layout.twig
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/htmx.org@2/dist/htmx.min.js"></script>
    
    <style>
        body { height: 100vh; overflow: hidden; }
        .content-area { overflow-y: auto; }
        .sidebar-link {
            transition: all 0.2s;
        }
        .sidebar-link:hover {
            background-color: #1f2937;
        }
        .sidebar-link-active {
            background-color: #374151;
            border-left: 4px solid #3b82f6;
        }

        /* Loading Indicator */
        #loading-indicator {
            display: none;
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.85);
            z-index: 50;
            align-items: center;
            justify-content: center;
        }
        .spinner {
            border: 4px solid #e5e7eb;
            border-top: 4px solid #3b82f6;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>

    <!-- Auto-update CSRF token -->
    <script>
        document.addEventListener('htmx:afterRequest', function(evt) {
            const newToken = evt.detail.xhr.getResponseHeader('X-New-CSRFToken');
            if (newToken) {
                const body = document.body;
                let headers = JSON.parse(body.getAttribute('hx-headers') || '{}');
                headers['X-CSRFToken'] = newToken;
                body.setAttribute('hx-headers', JSON.stringify(headers));
            }
        });

        // Show/Hide Loading Indicator
        document.addEventListener('htmx:beforeRequest', function() {
            document.getElementById('loading-indicator').style.display = 'flex';
        });

        document.addEventListener('htmx:afterRequest', function() {
            document.getElementById('loading-indicator').style.display = 'none';
        });
    </script>
</head>
<body 
      hx-headers='{"X-CSRFToken": "{{ csrf_token }}"}'
      class="bg-gray-950 text-gray-100 flex flex-col">

    {% include 'header.twig' %}

    <div class="flex flex-1 overflow-hidden relative">
        {% include 'sidebar.twig' with { 'current_page': current_page } %}

        <main id="content-area" 
              class="flex-1 content-area p-8 bg-gray-100 text-gray-900 overflow-y-auto relative">
            
            <!-- Loading Indicator -->
            <div id="loading-indicator">
                <div class="text-center">
                    <div class="spinner mx-auto mb-4"></div>
                    <p class="text-gray-600 text-sm">Loading...</p>
                </div>
            </div>

            {% include page_content %}
        </main>
    </div>

</body>
</html>
```

### 2. (Optional but Recommended) Make loading faster visually

You can also add a small delay before hiding the loader for better UX (optional):

```twig
<!-- Add this inside the afterRequest listener -->
document.addEventListener('htmx:afterRequest', function() {
    setTimeout(() => {
        document.getElementById('loading-indicator').style.display = 'none';
    }, 150);
});
```

## Final folder structure

``text
├── index.php
├── bootstrap.php
├── csrf.php
├── process_form.php
├── composer.json
├── templates/
│   ├── layout.twig
│   ├── header.twig
│   ├── sidebar.twig
│   └── pages/
│       ├── home.twig
│       ├── reports.twig
│       ├── users.twig
│       ├── settings.twig
│       └── example_form.twig
└── var/cache/twig/          # Twig cache (git ignored)
```
