# BIIGLE Point To Polygon Module

[![Test status](https://github.com/biigle/ptp/workflows/Tests/badge.svg)](https://github.com/biigle/ptp/actions?query=workflow%3ATests)

A BIIGLE module for point to polygon conversion.

## Installation

1. Run `composer require biigle/ptp`.
2. Install the Python dependencies with `pip install -r requirements.txt`.
3. Add `Biigle\Modules\Ptp\PtpServiceProvider::class` to the `providers` array in `config/app.php`.
4. Run `php artisan vendor:publish --tag=public` to refresh the public assets of the modules. Do this for every update of this module.
5. Run `docker-compose exec app php artisan migrate` to create the new database tables.
6. Configure a storage disk for PTP patches and their SVG overlays. Set the `PTP_PATCH_STORAGE_DISK` variable in the `.env` file to the name of the configured disk. 
   The content of the storage disk should be publicly accessible. Example for local disk in `config/filesystems.php`:
    ```php
    // PTP_PATCH_STORAGE_DISK
    'ptp' => [
        'driver' => 'local',
        'root' => storage_path('app/public/ptp-patches'),
        'url' => env('APP_URL').'/storage/ptp-patches',
        'visibility' => 'public',
    ],
    ```
   This requires the link `storage -> ../storage/app/public` in the `public` directory.
   If the link has not been created before (e.g. during the setup of MAIA), you can create it by running ``` php artisan storage:link```.
    
    Set the following variable in `.env` (optional, as "ptp" is already the default):

    ```
   PTP_PATCH_STORAGE_DISK=ptp
   ``` 

   6.1. Possible alternative for step 6. (Experimental, not properly tested):
   Since the PTP-Module serves patches and SVG overlays through authenticated routes with volume access checks, a private filesystem disk could also work:
   Example configuration in `config/filesystems.php`:
    ```php
    // PTP_PATCH_STORAGE_DISK
    'ptp' => [
        'driver' => 'local',
        'root' => storage_path('ptp-patches'),
    ],
    ```
   This does not require a public URL or storage link. However, this has not been tested so far. 

## Configuration

Processing jobs require a GPU and are submitted to the `default` queue of the `gpu` connection. You can configure these with the `PTP_JOB_QUEUE` and `PTP_JOB_CONNECTION` environment variables.

## Developing

Take a look at the [development guide](https://github.com/biigle/core/blob/master/DEVELOPING.md) of the core repository to get started with the development setup.

Want to develop a new module? Head over to the [biigle/ptp](https://github.com/biigle/ptp) template repository.

## Contributions and bug reports

Contributions to BIIGLE are always welcome. Check out the [contribution guide](https://github.com/biigle/core/blob/master/CONTRIBUTING.md) to get started.
