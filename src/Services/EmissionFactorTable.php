<?php

declare(strict_types=1);

namespace App\Services;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Emission factors (kg CO2 eq per unit) read from the open CSV file (EMISSION_FACTORS_FILE),
 * the same format as GreenBluePEF. A row with an empty country is generic; a row with a country
 * code overrides it for that country. The newest year wins.
 */
final class EmissionFactorTable
{
    /** @var array<string, array<string, array{value: float, year: int, row: array<string, string>}>>|null code => country ('' = generic) => factor */
    private ?array $factors = null;

    public function __construct(
        #[Autowire('%env(resolve:EMISSION_FACTORS_FILE)%')]
        private readonly string $file,
    ) {
    }

    public function get(string $code, ?string $countryIso2 = null): float
    {
        return $this->find($code, $countryIso2)['value'];
    }

    /**
     * @return array{value: float, year: int, row: array<string, string>}
     */
    public function find(string $code, ?string $countryIso2 = null): array
    {
        $byCountry = $this->all()[$code] ?? throw new \InvalidArgumentException(sprintf(
            'No emission factor "%s" in %s.',
            $code,
            basename($this->file),
        ));
        $iso = strtoupper((string) $countryIso2);

        return $byCountry[$iso] ?? $byCountry[''] ?? reset($byCountry);
    }

    /**
     * @return array<string, array<string, array{value: float, year: int, row: array<string, string>}>>
     */
    public function all(): array
    {
        if ($this->factors !== null) {
            return $this->factors;
        }

        $fh = @fopen($this->file, 'rb');
        if ($fh === false) {
            throw new \RuntimeException(sprintf('Emission factor file not found: %s', $this->file));
        }
        $header = array_map('trim', (array) fgetcsv($fh, escape: ''));
        $factors = [];
        while (($cells = fgetcsv($fh, escape: '')) !== false) {
            if (\count($cells) !== \count($header)) {
                continue;
            }
            $row = array_combine($header, array_map('trim', $cells));
            if ($row['code'] === '' || !is_numeric($row['value'])) {
                continue;
            }
            $iso = strtoupper($row['country_iso2'] ?? '');
            $year = (int) ($row['year'] ?? 0);
            if (!isset($factors[$row['code']][$iso]) || $factors[$row['code']][$iso]['year'] < $year) {
                $factors[$row['code']][$iso] = ['value' => (float) $row['value'], 'year' => $year, 'row' => $row];
            }
        }
        fclose($fh);

        return $this->factors = $factors;
    }
}
