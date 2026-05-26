# Modern Dashboard - PHP + Twig + HTMX

A modernized dashboard converted from a legacy HTML `<frameset>` / `<frame>` application into a clean, responsive, and maintainable single-page layout.

## Features

- **Persistent Sidebar** with dynamic content loading (no full page reloads)
- **Responsive Design** (works on desktop, tablet, and mobile)
- **HTMX** for smooth AJAX navigation
- **Twig** templating engine for clean separation of logic and presentation
- **Built-in CSRF Protection** with automatic token regeneration
- **Loading Indicators** for better user experience
- **Tailwind CSS** for modern styling

## Tech Stack

- **PHP** 8.1+
- **Twig** 3.x (Templating)
- **HTMX** 2.x (Dynamic UI without heavy JavaScript)
- **Tailwind CSS** (via CDN)
- **Composer** (Dependency Management)

## Project Structure

```text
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


## Installation

1. Clone the repository:
   ```bash
   git clone <your-repo-url>
   cd htmx-dashboard
   ```
2. Install dependencies:
   ```bash
   composer install
   ```
3. Create required directories:
    ```bash
    mkdir -p var/cache/twig
    chmod -R 777 var/cache
    ```
4. Start your PHP development server:
    ```bash
   php -S localhost:8000
   ```
5. Open your browser and navigate to `http://localhost:8000` to see the dashboard in action.

## Acknowledgments

This dashboard was modernized from a legacy HTML Frameset project with substantial assistance from Grok, an AI built by xAI.

**Special thanks to Grok (by xAI)** for providing:

- Architecture design and migration strategy
- Twig + HTMX integration examples
- Secure CSRF protection with token regeneration
- Loading indicators and UX enhancements
- Step-by-step guidance throughout the process
- AI Assistant: Grok by xAI

## License

This project is open-sourced under the MIT License.