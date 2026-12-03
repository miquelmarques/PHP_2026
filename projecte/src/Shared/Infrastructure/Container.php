<?php
declare(strict_types=1);

namespace AthNet\Shared\Infrastructure;

use AthNet\Activitats\Application\EliminarActivitat;
use AthNet\Activitats\Application\ModificarActivitat;
use AthNet\Activitats\Application\RegistrarActivitat;
use AthNet\Activitats\Infrastructure\MysqlActivitatRepository;
use AthNet\Activitats\Infrastructure\Query\ActivitatQuery;
use AthNet\Competicions\Application\CancelarInscripcio;
use AthNet\Competicions\Application\CrearCompeticio;
use AthNet\Competicions\Application\EliminarCompeticio;
use AthNet\Competicions\Application\InscriureUsuari;
use AthNet\Competicions\Application\ModificarCompeticio;
use AthNet\Competicions\Infrastructure\MysqlCompeticioRepository;
use AthNet\Competicions\Infrastructure\MysqlInscripcioRepository;
use AthNet\Competicions\Infrastructure\Query\CompeticioQuery;
use AthNet\Shared\Domain\Clock;
use AthNet\Shared\Infrastructure\Http\SessionAuth;
use AthNet\Usuaris\Application\IniciarSessio;
use AthNet\Usuaris\Application\RegistrarUsuari;
use AthNet\Usuaris\Infrastructure\MysqlUsuariRepository;
use AthNet\Usuaris\Infrastructure\PhpPasswordHasher;
use AthNet\Usuaris\Infrastructure\Query\UsuariQuery;

/**
 * Contenidor de dependències mínim: aquí és l'únic lloc on es decideix
 * quina implementació (MySQL, sessió PHP...) rep cada port.
 */
final class Container
{
    /** @var array<string, object> */
    private array $services = [];

    public function __construct(private readonly array $config)
    {
    }

    private function get(string $id, callable $factory): object
    {
        return $this->services[$id] ??= $factory();
    }

    // ---- Infraestructura -------------------------------------------------

    public function pdo(): \PDO
    {
        return $this->get('pdo', fn () => PdoFactory::create($this->config['db']));
    }

    public function clock(): Clock
    {
        return $this->get('clock', fn () => new SystemClock());
    }

    public function auth(): SessionAuth
    {
        return $this->get('auth', fn () => new SessionAuth($this->usuaris()));
    }

    // ---- Repositoris -----------------------------------------------------

    private function usuaris(): MysqlUsuariRepository
    {
        return $this->get('usuaris', fn () => new MysqlUsuariRepository($this->pdo()));
    }

    private function competicions(): MysqlCompeticioRepository
    {
        return $this->get('competicions', fn () => new MysqlCompeticioRepository($this->pdo()));
    }

    private function inscripcions(): MysqlInscripcioRepository
    {
        return $this->get('inscripcions', fn () => new MysqlInscripcioRepository($this->pdo()));
    }

    private function activitats(): MysqlActivitatRepository
    {
        return $this->get('activitats', fn () => new MysqlActivitatRepository($this->pdo()));
    }

    // ---- Casos d'ús (escriptura) ----------------------------------------

    public function iniciarSessio(): IniciarSessio
    {
        return new IniciarSessio($this->usuaris(), new PhpPasswordHasher());
    }

    public function registrarUsuari(): RegistrarUsuari
    {
        return new RegistrarUsuari($this->usuaris(), new PhpPasswordHasher());
    }

    public function crearCompeticio(): CrearCompeticio
    {
        return new CrearCompeticio($this->competicions());
    }

    public function modificarCompeticio(): ModificarCompeticio
    {
        return new ModificarCompeticio($this->competicions());
    }

    public function eliminarCompeticio(): EliminarCompeticio
    {
        return new EliminarCompeticio($this->competicions(), $this->activitats());
    }

    public function inscriureUsuari(): InscriureUsuari
    {
        return new InscriureUsuari($this->competicions(), $this->inscripcions(), $this->clock());
    }

    public function cancelarInscripcio(): CancelarInscripcio
    {
        return new CancelarInscripcio($this->competicions(), $this->inscripcions(), $this->activitats(), $this->clock());
    }

    public function registrarActivitat(): RegistrarActivitat
    {
        return new RegistrarActivitat($this->activitats(), $this->competicions(), $this->inscripcions(), $this->clock());
    }

    public function modificarActivitat(): ModificarActivitat
    {
        return new ModificarActivitat($this->activitats());
    }

    public function eliminarActivitat(): EliminarActivitat
    {
        return new EliminarActivitat($this->activitats());
    }

    // ---- Consultes (lectura) --------------------------------------------

    public function usuariQuery(): UsuariQuery
    {
        return $this->get('usuariQuery', fn () => new UsuariQuery($this->pdo()));
    }

    public function competicioQuery(): CompeticioQuery
    {
        return $this->get('competicioQuery', fn () => new CompeticioQuery($this->pdo()));
    }

    public function activitatQuery(): ActivitatQuery
    {
        return $this->get('activitatQuery', fn () => new ActivitatQuery($this->pdo()));
    }
}
