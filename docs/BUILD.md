# Building OSPOS

## For Developers and Hobbyists Only

If you are a developer and need to add unique features to OSPOS, you can download the raw code from the github repository and make changes.  If it's a really cool change that might benefit others, we ask that you consider contributing it to the project.

After you've made your changes, you will need to do a "BUILD" on it to add all necessary components that OSPOS needs to be a fully functional application.

This documents the "How to Build" process.

The goal here is to set up and configure the build process so that the actual build is as simple as possible.

The build process uses the build tools "npm" and "gulp" to piece everything together.

## Prerequisites

- Install PHP and the extensions listed in `composer.json`, Composer 2, and Node.js 22 or later with npm.
- Use an empty MySQL database for a fresh install and a separate database for PHPUnit.

## The Workflow

Run these commands from the project root:

```sh
composer install
npm ci
npm run build
```

Keep both lockfiles. Gulp writes `public/resources` and inserts the corresponding versioned asset tags into `app/Views/login.php`, `app/Views/configs/manage.php`, `app/Views/partial/header.php`, and `app/Views/reports/graphical.php`. Build in a separate distribution directory to keep the source checkout clean. For example, export `HEAD` with `git archive --format=zip --output=../ospos-build.zip HEAD`, extract it into a new directory, and run the commands there. Serve that directory's `public` folder with its generated views and assets together.

Note: If you receive messages similar to 'codeigniter4/framework v4.3.1 requires ext-intl', this is an indicator that you do not have intl enabled in php.ini

Copy `.env.example` to `.env` in the build directory and configure credentials for the dedicated database. Keep `.env` private. For local development on port 38084, set `app.baseURL` to `http://127.0.0.1:38084/` and include `127.0.0.1:38084` in `app.allowedHostnames`. Include the port in the allowed host entry so login redirects and asset requests preserve it.

```sh
php spark migrate
php spark serve --host 127.0.0.1 --port 38084
```

Open `http://127.0.0.1:38084/login`. For the customer CSV worker, run `php spark jobs:customers` from the same build directory and with the same application database. For PHPUnit, configure `database.tests` to use its separate database and run `php vendor/bin/phpunit --no-coverage`. See [installation instructions](INSTALL.md) for the supported PHP extensions and first login.

### Windows Platform

Using an `.env` file is a convenient approach to store OSPOS configuration.

I've added the following Powershell scripts to make my life a bit easier, which I share with you.

* `tools/build/build.ps1` - Which runs the build but also restores the .env from a backup I make of it in a specifically placed folder. I place a copy of the configured .env file in a folder that has the following path from the working folder: `../env/<working-folder-name>/.env`

### Containerized setup
Development using docker has the advantage that all the application's dependencies are contained within the docker environment. During development we want to have a live version of the code in the container when we edit it. This is accomplished by mounting the application folder within the /app of the docker container. 

The file permissions for the repository in the container should be the same as on the host. That's why we have to startthe PHP process in docker with the host current uid. 

```
export USERID=$(id -u)
export GROUPID=$(id -g)
docker-compose -f docker-compose.dev.yml up
```

## The Result

The build creates a developer version of a runnable instance of OSPOS.  It contains a ton of developer stuff that **should not be deployed to a production environment**.

Again, the results of this build is NOT something that should be used for production.

However, the zip and tar files, found in the root `dist` folder, are created as part of the build process and can be used for deploying a ***trial production*** instance of OSPOS.

Only official releases should be used for real production.  There is significant risk of failure should you chose to deploy a development branch or even a master branch that the development team hasn't signed off on.

Good luck with your build. Please report any issues you encounter.
