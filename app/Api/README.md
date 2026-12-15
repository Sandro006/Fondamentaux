# API layer (`App\Api`)

Adaptation of the TP *Webservice-Versions* organization to this repository's
layered layout. Nothing from the existing application was moved.

| TP layout | This repository |
| --- | --- |
| `app/index.php` | `public/index.php` + `app/config/bootstrap.php` |
| `models/CommandeModel.php` | `App\Repository\CommandeRepository` (+ `App\Service\CommandeService`) |
| `controllers/web/` | `App\Controller\` |
| `api/routes.php` | API route groups in `app/config/routes.php` |
| `api/Reponse.php` | `App\Api\Reponse` |
| `api/DeprecationMiddleware.php` | `App\Middleware\DeprecationMiddleware` |
| `api/v1/...` | `App\Api\V1\...` |
| `api/v2/...` | `App\Api\V2\...` |
| `docs/API.md` | `docs/API.md` |
| `tests/v1.sh`, `tests/v2.sh` | `tests/v1.sh`, `tests/v2.sh` |

## Rules

- The model/repository layer is shared: no SQL in API controllers.
- A version only owns its output format (presenter) and its error format.
- Routes are declared in `app/config/routes.php`, never inside a controller.
- Controllers inject `flight\Engine` and services; they never call `Flight::`.
