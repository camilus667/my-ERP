<?php

namespace Aureus\SaasManager\Services;

use Illuminate\Support\Facades\DB;

class GeoDataService
{
    public static function getCountriesCatalog(): array
    {
        return [
            'AR' => ['name' => 'Argentina', 'phone_code' => 54],
            'BO' => ['name' => 'Bolivia', 'phone_code' => 591],
            'BR' => ['name' => 'Brasil', 'phone_code' => 55],
            'CL' => ['name' => 'Chile', 'phone_code' => 56],
            'CO' => ['name' => 'Colombia', 'phone_code' => 57],
            'CR' => ['name' => 'Costa Rica', 'phone_code' => 506],
            'CU' => ['name' => 'Cuba', 'phone_code' => 53],
            'DO' => ['name' => 'República Dominicana', 'phone_code' => 1809],
            'EC' => ['name' => 'Ecuador', 'phone_code' => 593],
            'ES' => ['name' => 'España', 'phone_code' => 34],
            'GT' => ['name' => 'Guatemala', 'phone_code' => 502],
            'HN' => ['name' => 'Honduras', 'phone_code' => 504],
            'MX' => ['name' => 'México', 'phone_code' => 52],
            'NI' => ['name' => 'Nicaragua', 'phone_code' => 505],
            'PA' => ['name' => 'Panamá', 'phone_code' => 507],
            'PE' => ['name' => 'Perú', 'phone_code' => 51],
            'PR' => ['name' => 'Puerto Rico', 'phone_code' => 1787],
            'PY' => ['name' => 'Paraguay', 'phone_code' => 595],
            'SV' => ['name' => 'El Salvador', 'phone_code' => 503],
            'UY' => ['name' => 'Uruguay', 'phone_code' => 598],
            'VE' => ['name' => 'Venezuela', 'phone_code' => 58],
        ];
    }

    public static function getStatesCatalog(): array
    {
        return [
            'AR' => [
                'C' => 'Ciudad Autónoma de Buenos Aires', 'B' => 'Buenos Aires', 'K' => 'Catamarca',
                'H' => 'Chaco', 'U' => 'Chubut', 'X' => 'Córdoba', 'W' => 'Corrientes',
                'E' => 'Entre Ríos', 'P' => 'Formosa', 'Y' => 'Jujuy', 'L' => 'La Pampa',
                'F' => 'La Rioja', 'M' => 'Mendoza', 'N' => 'Misiones', 'Q' => 'Neuquén',
                'R' => 'Río Negro', 'A' => 'Salta', 'J' => 'San Juan', 'D' => 'San Luis',
                'Z' => 'Santa Cruz', 'S' => 'Santa Fe', 'G' => 'Santiago del Estero',
                'V' => 'Tierra del Fuego', 'T' => 'Tucumán',
            ],
            'BO' => [
                'C' => 'Cochabamba', 'H' => 'Chuquisaca', 'B' => 'El Beni', 'L' => 'La Paz',
                'O' => 'Oruro', 'N' => 'Pando', 'P' => 'Potosí', 'S' => 'Santa Cruz', 'T' => 'Tarija',
            ],
            'BR' => [
                'AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas',
                'BA' => 'Bahia', 'CE' => 'Ceará', 'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo',
                'GO' => 'Goiás', 'MA' => 'Maranhão', 'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul',
                'MG' => 'Minas Gerais', 'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná',
                'PE' => 'Pernambuco', 'PI' => 'Piauí', 'RJ' => 'Rio de Janeiro',
                'RN' => 'Rio Grande do Norte', 'RS' => 'Rio Grande do Sul', 'RO' => 'Rondônia',
                'RR' => 'Roraima', 'SC' => 'Santa Catarina', 'SP' => 'São Paulo',
                'SE' => 'Sergipe', 'TO' => 'Tocantins',
            ],
            'CL' => [
                'AP' => 'Arica y Parinacota', 'TA' => 'Tarapacá', 'AN' => 'Antofagasta',
                'AT' => 'Atacama', 'CO' => 'Coquimbo', 'VS' => 'Valparaíso',
                'RM' => 'Región Metropolitana de Santiago', 'LI' => "O'Higgins", 'ML' => 'Maule',
                'NB' => 'Ñuble', 'BI' => 'Biobío', 'AR' => 'La Araucanía',
                'LR' => 'Los Ríos', 'LL' => 'Los Lagos', 'AI' => 'Aysén',
                'MA' => 'Magallanes y de la Antártica Chilena',
            ],
            'CO' => [
                'AMA' => 'Amazonas', 'ANT' => 'Antioquia', 'ARA' => 'Arauca', 'ATL' => 'Atlántico',
                'DC' => 'Bogotá D.C.', 'BOL' => 'Bolívar', 'BOY' => 'Boyacá', 'CAL' => 'Caldas',
                'CAQ' => 'Caquetá', 'CAS' => 'Casanare', 'CAU' => 'Cauca', 'CES' => 'Cesar',
                'CHO' => 'Chocó', 'COR' => 'Córdoba', 'CUN' => 'Cundinamarca', 'GUA' => 'Guainía',
                'GUV' => 'Guaviare', 'HUI' => 'Huila', 'LAG' => 'La Guajira', 'MAG' => 'Magdalena',
                'MET' => 'Meta', 'NAR' => 'Nariño', 'NSA' => 'Norte de Santander', 'PUT' => 'Putumayo',
                'QUI' => 'Quindío', 'RIS' => 'Risaralda', 'SAP' => 'San Andrés y Providencia',
                'SAN' => 'Santander', 'SUC' => 'Sucre', 'TOL' => 'Tolima',
                'VAC' => 'Valle del Cauca', 'VAU' => 'Vaupés', 'VID' => 'Vichada',
            ],
            'CR' => [
                'A' => 'Alajuela', 'C' => 'Cartago', 'G' => 'Guanacaste', 'H' => 'Heredia',
                'L' => 'Limón', 'P' => 'Puntarenas', 'SJ' => 'San José',
            ],
            'CU' => [
                '15' => 'Artemisa', '09' => 'Camagüey', '08' => 'Ciego de Ávila', '06' => 'Cienfuegos',
                '12' => 'Granma', '14' => 'Guantánamo', '11' => 'Holguín', '99' => 'Isla de la Juventud',
                '03' => 'La Habana', '10' => 'Las Tunas', '04' => 'Matanzas', '16' => 'Mayabeque',
                '01' => 'Pinar del Río', '07' => 'Sancti Spíritus', '13' => 'Santiago de Cuba',
                '05' => 'Villa Clara',
            ],
            'DO' => [
                '02' => 'Azua', '03' => 'Baoruco', '04' => 'Barahona', '05' => 'Dajabón',
                '01' => 'Distrito Nacional', '06' => 'Duarte', '08' => 'El Seibo', '07' => 'Elías Piña',
                '09' => 'Espaillat', '30' => 'Hato Mayor', '19' => 'Hermanas Mirabal',
                '10' => 'Independencia', '11' => 'La Altagracia', '12' => 'La Romana',
                '13' => 'La Vega', '14' => 'María Trinidad Sánchez', '28' => 'Monseñor Nouel',
                '15' => 'Monte Cristi', '29' => 'Monte Plata', '16' => 'Pedernales',
                '17' => 'Peravia', '18' => 'Puerto Plata', '20' => 'Samaná',
                '21' => 'San Cristóbal', '31' => 'San José de Ocoa', '22' => 'San Juan',
                '23' => 'San Pedro de Macorís', '24' => 'Sánchez Ramírez', '25' => 'Santiago',
                '26' => 'Santiago Rodríguez', '32' => 'Santo Domingo', '27' => 'Valverde',
            ],
            'EC' => [
                'A' => 'Azuay', 'B' => 'Bolívar', 'F' => 'Cañar', 'C' => 'Carchi',
                'H' => 'Chimborazo', 'X' => 'Cotopaxi', 'O' => 'El Oro', 'E' => 'Esmeraldas',
                'W' => 'Galápagos', 'G' => 'Guayas', 'I' => 'Imbabura', 'L' => 'Loja',
                'R' => 'Los Ríos', 'M' => 'Manabí', 'S' => 'Morona Santiago', 'N' => 'Napo',
                'D' => 'Orellana', 'Y' => 'Pastaza', 'P' => 'Pichincha', 'SE' => 'Santa Elena',
                'SD' => 'Santo Domingo de los Tsáchilas', 'U' => 'Sucumbíos', 'T' => 'Tungurahua',
                'Z' => 'Zamora Chinchipe',
            ],
            'ES' => [
                'VI' => 'Álava', 'AB' => 'Albacete', 'A' => 'Alicante', 'AL' => 'Almería',
                'O' => 'Asturias', 'AV' => 'Ávila', 'BA' => 'Badajoz', 'PM' => 'Baleares',
                'B' => 'Barcelona', 'BU' => 'Burgos', 'CC' => 'Cáceres', 'CA' => 'Cádiz',
                'S' => 'Cantabria', 'CS' => 'Castellón', 'CE' => 'Ceuta', 'CR' => 'Ciudad Real',
                'CO' => 'Córdoba', 'C' => 'A Coruña', 'CU' => 'Cuenca', 'GI' => 'Girona',
                'GR' => 'Granada', 'GU' => 'Guadalajara', 'SS' => 'Guipúzcoa', 'H' => 'Huelva',
                'HU' => 'Huesca', 'J' => 'Jaén', 'LE' => 'León', 'L' => 'Lleida',
                'LU' => 'Lugo', 'M' => 'Madrid', 'MA' => 'Málaga', 'ML' => 'Melilla',
                'MU' => 'Murcia', 'NA' => 'Navarra', 'OR' => 'Ourense', 'P' => 'Palencia',
                'GC' => 'Las Palmas', 'PO' => 'Pontevedra', 'LO' => 'La Rioja', 'SA' => 'Salamanca',
                'TF' => 'Santa Cruz de Tenerife', 'SG' => 'Segovia', 'SE' => 'Sevilla', 'SO' => 'Soria',
                'T' => 'Tarragona', 'TE' => 'Teruel', 'TO' => 'Toledo', 'V' => 'Valencia',
                'VA' => 'Valladolid', 'BI' => 'Vizcaya', 'ZA' => 'Zamora', 'Z' => 'Zaragoza',
            ],
            'GT' => [
                'AV' => 'Alta Verapaz', 'BV' => 'Baja Verapaz', 'CM' => 'Chimaltenango',
                'CQ' => 'Chiquimula', 'PR' => 'El Progreso', 'ES' => 'Escuintla',
                'GU' => 'Guatemala', 'HU' => 'Huehuetenango', 'IZ' => 'Izabal',
                'JA' => 'Jalapa', 'JU' => 'Jutiapa', 'PE' => 'Petén',
                'QZ' => 'Quetzaltenango', 'QC' => 'Quiché', 'RE' => 'Retalhuleu',
                'SA' => 'Sacatepéquez', 'SM' => 'San Marcos', 'SR' => 'Santa Rosa',
                'SO' => 'Sololá', 'SU' => 'Suchitepéquez', 'TO' => 'Totonicapán',
                'ZA' => 'Zacapa',
            ],
            'HN' => [
                'AT' => 'Atlántida', 'CH' => 'Choluteca', 'CL' => 'Colón', 'CM' => 'Comayagua',
                'CP' => 'Copán', 'CR' => 'Cortés', 'EP' => 'El Paraíso', 'FM' => 'Francisco Morazán',
                'GD' => 'Gracias a Dios', 'IN' => 'Intibucá', 'IB' => 'Islas de la Bahía',
                'LP' => 'La Paz', 'LE' => 'Lempira', 'OC' => 'Ocotepeque', 'OL' => 'Olancho',
                'SB' => 'Santa Bárbara', 'VA' => 'Valle', 'YO' => 'Yoro',
            ],
            'MX' => [
                'AGU' => 'Aguascalientes', 'BCN' => 'Baja California', 'BCS' => 'Baja California Sur',
                'CAM' => 'Campeche', 'CHP' => 'Chiapas', 'CHH' => 'Chihuahua',
                'CMX' => 'Ciudad de México', 'COA' => 'Coahuila', 'COL' => 'Colima',
                'DUR' => 'Durango', 'GUA' => 'Guanajuato', 'GRO' => 'Guerrero',
                'HID' => 'Hidalgo', 'JAL' => 'Jalisco', 'MEX' => 'Estado de México',
                'MIC' => 'Michoacán', 'MOR' => 'Morelos', 'NAY' => 'Nayarit',
                'NLE' => 'Nuevo León', 'OAX' => 'Oaxaca', 'PUE' => 'Puebla',
                'QUE' => 'Querétaro', 'ROO' => 'Quintana Roo', 'SLP' => 'San Luis Potosí',
                'SIN' => 'Sinaloa', 'SON' => 'Sonora', 'TAB' => 'Tabasco',
                'TAM' => 'Tamaulipas', 'TLA' => 'Tlaxcala', 'VER' => 'Veracruz',
                'YUC' => 'Yucatán', 'ZAC' => 'Zacatecas',
            ],
            'NI' => [
                'BO' => 'Boaco', 'CA' => 'Carazo', 'CI' => 'Chinandega', 'CO' => 'Chontales',
                'ES' => 'Estelí', 'GR' => 'Granada', 'JI' => 'Jinotega', 'LE' => 'León',
                'MD' => 'Madriz', 'MN' => 'Managua', 'MS' => 'Masaya', 'MT' => 'Matagalpa',
                'NS' => 'Nueva Segovia', 'AN' => 'Costa Caribe Norte', 'AS' => 'Costa Caribe Sur',
                'SJ' => 'Río San Juan', 'RI' => 'Rivas',
            ],
            'PA' => [
                '1' => 'Bocas del Toro', '4' => 'Chiriquí', '2' => 'Coclé', '3' => 'Colón',
                '5' => 'Darién', 'EM' => 'Emberá-Wounaan', 'KY' => 'Guna Yala', '6' => 'Herrera',
                '7' => 'Los Santos', 'NB' => 'Ngäbe-Buglé', '8' => 'Panamá',
                '10' => 'Panamá Oeste', '9' => 'Veraguas',
            ],
            'PE' => [
                'AMA' => 'Amazonas', 'ANC' => 'Áncash', 'APU' => 'Apurímac', 'ARE' => 'Arequipa',
                'AYA' => 'Ayacucho', 'CAJ' => 'Cajamarca', 'CAL' => 'Callao', 'CUS' => 'Cusco',
                'HUV' => 'Huancavelica', 'HUC' => 'Huánuco', 'ICA' => 'Ica', 'JUN' => 'Junín',
                'LAL' => 'La Libertad', 'LAM' => 'Lambayeque', 'LIM' => 'Lima', 'LOR' => 'Loreto',
                'MDD' => 'Madre de Dios', 'MOQ' => 'Moquegua', 'PAS' => 'Pasco', 'PIU' => 'Piura',
                'PUN' => 'Puno', 'SAM' => 'San Martín', 'TAC' => 'Tacna', 'TUM' => 'Tumbes',
                'UCA' => 'Ucayali',
            ],
            'PR' => [
                'SJ' => 'San Juan', 'BY' => 'Bayamón', 'CA' => 'Carolina', 'PO' => 'Ponce',
                'CG' => 'Caguas', 'GY' => 'Guaynabo', 'AR' => 'Arecibo', 'MY' => 'Mayagüez',
            ],
            'PY' => [
                '16' => 'Alto Paraguay', '10' => 'Alto Paraná', '13' => 'Amambay', 'ASU' => 'Asunción',
                '19' => 'Boquerón', '5' => 'Caaguazú', '6' => 'Caazapá', '14' => 'Canindeyú',
                '11' => 'Central', '1' => 'Concepción', '3' => 'Cordillera', '4' => 'Guairá',
                '7' => 'Itapúa', '8' => 'Misiones', '12' => 'Ñeembucú', '9' => 'Paraguarí',
                '15' => 'Presidente Hayes', '2' => 'San Pedro',
            ],
            'SV' => [
                'AH' => 'Ahuachapán', 'CA' => 'Cabañas', 'CH' => 'Chalatenango', 'CU' => 'Cuscatlán',
                'LI' => 'La Libertad', 'PA' => 'La Paz', 'UN' => 'La Unión', 'MO' => 'Morazán',
                'SM' => 'San Miguel', 'SS' => 'San Salvador', 'SV' => 'San Vicente',
                'SA' => 'Santa Ana', 'SO' => 'Sonsonate', 'US' => 'Usulután',
            ],
            'UY' => [
                'AR' => 'Artigas', 'CA' => 'Canelones', 'CL' => 'Cerro Largo', 'CO' => 'Colonia',
                'DU' => 'Durazno', 'FS' => 'Flores', 'FD' => 'Florida', 'LA' => 'Lavalleja',
                'MA' => 'Maldonado', 'MO' => 'Montevideo', 'PA' => 'Paysandú', 'RN' => 'Río Negro',
                'RV' => 'Rivera', 'RO' => 'Rocha', 'SA' => 'Salto', 'SJ' => 'San José',
                'SO' => 'Soriano', 'TA' => 'Tacuarembó', 'TT' => 'Treinta y Tres',
            ],
            'VE' => [
                'Z' => 'Amazonas', 'B' => 'Anzoátegui', 'C' => 'Apure', 'D' => 'Aragua',
                'E' => 'Barinas', 'F' => 'Bolívar', 'G' => 'Carabobo', 'H' => 'Cojedes',
                'Y' => 'Delta Amacuro', 'A' => 'Distrito Capital', 'I' => 'Falcón',
                'J' => 'Guárico', 'X' => 'La Guaira', 'K' => 'Lara', 'L' => 'Mérida',
                'M' => 'Miranda', 'N' => 'Monagas', 'O' => 'Nueva Esparta', 'P' => 'Portuguesa',
                'R' => 'Sucre', 'S' => 'Táchira', 'T' => 'Trujillo', 'U' => 'Yaracuy',
                'V' => 'Zulia',
            ],
        ];
    }

    public static function syncIfNeeded(string $connectionName = 'pgsql'): void
    {
        try {
            $conn = DB::connection($connectionName);
            $schema = $conn->getSchemaBuilder();
            if (! $schema->hasTable('countries') || ! $schema->hasTable('states')) {
                return;
            }

            $hasDupes = $conn->table('countries')
                ->selectRaw('UPPER(TRIM(code)) as iso_code, COUNT(*) as cnt')
                ->groupByRaw('UPPER(TRIM(code))')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

            $peCount = $conn->table('states')
                ->join('countries', 'states.country_id', '=', 'countries.id')
                ->whereRaw('UPPER(TRIM(countries.code)) = ?', ['PE'])
                ->count();

            $esCount = $conn->table('states')
                ->join('countries', 'states.country_id', '=', 'countries.id')
                ->whereRaw('UPPER(TRIM(countries.code)) = ?', ['ES'])
                ->count();

            $hasStateDupes = $conn->table('states')
                ->selectRaw('country_id, LOWER(TRIM(name)) as state_name, COUNT(*) as cnt')
                ->groupByRaw('country_id, LOWER(TRIM(name))')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

            if ($hasDupes || $hasStateDupes || $peCount < 25 || $esCount < 50) {
                self::syncOnConnection($connectionName);
            }
        } catch (\Throwable) {
        }
    }

    public static function syncOnConnection(string $connectionName = 'tenant'): array
    {
        $conn = DB::connection($connectionName);
        $schema = $conn->getSchemaBuilder();

        if (! $schema->hasTable('countries') || ! $schema->hasTable('states')) {
            return ['deduped_countries' => 0, 'states_added' => 0];
        }

        $deduped = self::deduplicateCountries($conn, $schema);
        $dedupedStates = self::deduplicateStates($conn, $schema);
        $now = now();

        // Asegurar países de LATAM, Brasil y España con nombres en español
        $defaultCurrencyId = $conn->table('currencies')->where('active', true)->value('id')
            ?? $conn->table('currencies')->value('id');

        $countryIdByCode = [];
        foreach ($conn->table('countries')->get(['id', 'code']) as $row) {
            $countryIdByCode[strtoupper(trim((string) $row->code))] = $row->id;
        }

        foreach (self::getCountriesCatalog() as $code => $meta) {
            if (isset($countryIdByCode[$code])) {
                $conn->table('countries')
                    ->where('id', $countryIdByCode[$code])
                    ->update(['name' => $meta['name'], 'updated_at' => $now]);
            } else {
                $countryIdByCode[$code] = $conn->table('countries')->insertGetId([
                    'currency_id' => $defaultCurrencyId,
                    'phone_code' => $meta['phone_code'],
                    'code' => $code,
                    'name' => $meta['name'],
                    'state_required' => true,
                    'zip_required' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Insertar estados faltantes por país (sin duplicar por código o nombre)
        $statesAdded = 0;
        foreach (self::getStatesCatalog() as $countryCode => $states) {
            $countryId = $countryIdByCode[$countryCode] ?? null;
            if (! $countryId) {
                continue;
            }

            $existing = $conn->table('states')
                ->where('country_id', $countryId)
                ->get(['code', 'name']);

            $existingCodes = [];
            $existingNames = [];
            foreach ($existing as $st) {
                $existingCodes[strtoupper(trim((string) $st->code))] = true;
                $existingNames[mb_strtolower(trim((string) $st->name))] = true;
            }

            $toInsert = [];
            foreach ($states as $stateCode => $stateName) {
                $normCode = strtoupper(trim((string) $stateCode));
                $normName = mb_strtolower(trim($stateName));
                if (isset($existingCodes[$normCode]) || isset($existingNames[$normName])) {
                    continue;
                }

                $toInsert[] = [
                    'country_id' => $countryId,
                    'name' => $stateName,
                    'code' => $normCode,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (! empty($toInsert)) {
                $conn->table('states')->insert($toInsert);
                $statesAdded += count($toInsert);
            }
        }

        return [
            'deduped_countries' => $deduped,
            'deduped_states' => $dedupedStates,
            'states_added' => $statesAdded,
        ];
    }

    protected static function deduplicateStates($conn, $schema): int
    {
        $rows = $conn->table('states')->orderBy('id')->get(['id', 'country_id', 'name']);
        $byCountryAndName = [];
        foreach ($rows as $row) {
            $key = $row->country_id . '|' . mb_strtolower(trim((string) $row->name));
            $byCountryAndName[$key][] = $row->id;
        }

        $removed = 0;
        $refTables = ['companies', 'partners_partners'];

        foreach ($byCountryAndName as $ids) {
            if (count($ids) <= 1) {
                continue;
            }

            $keepId = array_shift($ids);

            foreach ($refTables as $table) {
                if ($schema->hasTable($table) && $schema->hasColumn($table, 'state_id')) {
                    $conn->table($table)->whereIn('state_id', $ids)->update(['state_id' => $keepId]);
                }
            }

            $removed += $conn->table('states')->whereIn('id', $ids)->delete();
        }

        return $removed;
    }

    protected static function deduplicateCountries($conn, $schema): int
    {
        $rows = $conn->table('countries')->orderBy('id')->get(['id', 'code']);
        $byCode = [];
        foreach ($rows as $row) {
            $code = strtoupper(trim((string) $row->code));
            if ($code === '') {
                continue;
            }
            $byCode[$code][] = $row->id;
        }

        $removed = 0;
        $refTables = ['states', 'companies', 'partners_partners'];

        foreach ($byCode as $ids) {
            if (count($ids) <= 1) {
                continue;
            }

            $keepId = array_shift($ids);

            foreach ($refTables as $table) {
                if ($schema->hasTable($table) && $schema->hasColumn($table, 'country_id')) {
                    $conn->table($table)->whereIn('country_id', $ids)->update(['country_id' => $keepId]);
                }
            }

            $removed += $conn->table('countries')->whereIn('id', $ids)->delete();
        }

        return $removed;
    }
}
