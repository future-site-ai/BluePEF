<?php

namespace App\Services;

class WaterService
{


    public function __construct(private readonly EmissionFactorTable $factors)
    {
    }


    /**
     * Generate report data from the raw answer map.
     *
     * @param array|null $answer Nested array like ['january' => ['rain_havrest'=>…, 'desalination'=>…, ...], …]
     * @return array|null
     *
     */
    function generateReportData(?array $answer): ?array
    {
        if(!$answer){
            return null;
        }

        // Define the variable labels (not strictly needed here, but kept for clarity)
        $variables = [
            'rain_havrest' => 'Rain-Havrest (mc)',
            'desalination' => 'Desalination (mc)',
            'municipal' => 'Municipal (mc)',
            'imported' => 'Imported (mc)',
            'imported_distance' => 'Imported Distance (KM)',
        ];

        // Emission factors per source
        // Emission factors from data/emission-factors (see DATA_SOURCES.md)
        $emissionFactor = [
            'rain_havrest' => $this->factors->get('WATER_RAIN_HARVEST'),
            'desalination' => $this->factors->get('WATER_DESALINATED'),
            'municipal' => $this->factors->get('WATER_MUNICIPAL'),
            'imported' => $this->factors->get('WATER_USAGE_IMPORTED_VOLUME'),
            'imported_distance' => $this->factors->get('WATER_USAGE_IMPORTED_DISTANCE'),
        ];

        $tableData = [];
        $total_over_all_mc = 0.0;
        $total_over_all_co2 = 0.0;

        foreach ($answer as $monthKey => $values) {
            $monthTotal = 0.0;
            $co2Total = 0.0;
            $row = [
                'month' => strtoupper($monthKey),
            ];

            // Loop over each source in this month
            foreach ($variables as $key => $_label) {
                // we skip 'imported_distance' as it's only for calculating imported factor
                if ($key === 'imported_distance') {
                    continue;
                }
                $val = isset($values[$key]) ? (float)$values[$key] : 0.0;
                $monthTotal += $val;
                $row[$key] = $val;

                if ($key !== 'imported') {
                    // simple factor
                    $co2 = $val * $emissionFactor[$key];
                } else {
                    // imported needs to include distance factor
                    $dist = isset($values['imported_distance']) ? (float)$values['imported_distance'] : 0.0;
                    $newFactor = $emissionFactor['imported'] + ($dist * $emissionFactor['imported_distance']);
                    $co2 = $val * $newFactor;
                }

                $co2Total += $co2;
                $row["{$key}_co2"] = $co2;
            }

            // add totals for this month
            $row['total_mc'] = $monthTotal;
            $row['total_co2'] = $co2Total;

            // accumulate grand totals
            $total_over_all_mc += $monthTotal;
            $total_over_all_co2 += $co2Total;

            $tableData[] = $row;
        }

        $totals = [
            'total_over_all_mc' => $total_over_all_mc,
            'total_over_all_co2' => $total_over_all_co2,
        ];

        return [
            'table' => $tableData,
            'totals' => $totals,
        ];
    }


    /**
     * @param array<string, array<string, numeric>> $answer
     *     e.g. [ 'january' => ['collected' => 10, 'reused' => 5, …], … ]
     * @return array{
     *     table: array<int, array{
     *         month: string,
     *         'collected': array{value: float, co2: float},
     *         'reused': array{value: float, co2: float},
     *         'discharge_sea': array{value: float, co2: float},
     *         'no_specific_treatment': array{value: float, co2: float},
     *         month_total: float,
     *         co2_total: float
     *     }>,
     *     totals: array{total_over_all_mc: float, total_over_all_co2: float}
     * }
     */
    function buildReportData(array $answer): array
    {
        // === static definitions ===
        $variables = [
            'collected' => 'Collected, pre-filtered (m3)',
            'reused' => 'Re-used (m3)',
            'discharge_sea' => 'Discharge to the sea (m3)',
            'no_specific_treatment' => 'No specific treatment (m3)',
        ];

        $emissionFactor = [
            'collected' => $this->factors->get('WASTEWATER_COLLECTED_SEWER'),
            'reused' => $this->factors->get('WASTEWATER_REUSED_CLOSED_LOOP'),
            'discharge_sea' => $this->factors->get('WASTEWATER_DISCHARGE_SEA'),
            'no_specific_treatment' => $this->factors->get('WASTEWATER_NO_SPECIFIC_REPORT'),
        ];

        // === accumulators ===
        $table = [];
        $total_over_all_mc = 0.0;
        $total_over_all_co2 = 0.0;

        // === build each month’s row ===
        foreach ($answer as $monthKey => $answerValues) {
            $monthTotal = 0.0;
            $co2Total = 0.0;

            // start the row with the month name
            $row = ['month' => $monthKey];

            // for each variable, pull the value (or 0) and compute CO2
            foreach ($variables as $key => $_label) {
                $value = isset($answerValues[$key])
                    ? (float)$answerValues[$key]
                    : 0.0;

                $co2 = $value * $emissionFactor[$key];

                $row[$key] = [
                    'value' => $value,
                    'co2' => $co2,
                ];

                $monthTotal += $value;
                $co2Total += $co2;
            }

            // add monthly totals
            $row['month_total'] = $monthTotal;
            $row['co2_total'] = $co2Total;

            // append row and update overall totals
            $table[] = $row;
            $total_over_all_mc += $monthTotal;
            $total_over_all_co2 += $co2Total;
        }

        // === return both arrays ===
        return [
            'table' => $table,
            'totals' => [
                'total_over_all_mc' => $total_over_all_mc,
                'total_over_all_co2' => $total_over_all_co2,
            ],
        ];
    }


}