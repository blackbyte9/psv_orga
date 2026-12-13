# Repository workflow

- Develop every feature and change in a separate working branch, never directly on `main`.
- Integrate changes into `main` exclusively through pull requests. `main` remains the live deployment source.
- The user reviews and merges pull requests personally. Agents must not merge pull requests.
- Do not merge, deploy, bypass branch protection, force-push to `main`, or delete `main` as part of implementation work.
- GitHub protection requires pull requests, applies to administrators, and disallows force-pushes and deletion. Do not weaken existing rules. Required reviews and CI checks are separate follow-up work.
- Use only synthetic data for local development. Never run demo setup or destructive migrations against production data.
- Laravel Boost is installed as a development dependency. Follow the application-specific Laravel guidelines in `CLAUDE.md` as well as these repository rules.

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
