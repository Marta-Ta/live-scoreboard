<?php

declare(strict_types=1);

namespace LiveScoreboard\Infrastructure;

use LiveScoreboard\Domain\Team;
use LiveScoreboard\Domain\TeamCode;

/**
 * Hard-coded, World Cup style list of national teams (FIFA codes).
 * Includes every team from the task example; it is not the official
 * field of any particular tournament.
 */
final class WorldCupTeams
{
    private const array TEAMS = [
        'MEX' => 'Mexico',
        'CAN' => 'Canada',
        'USA' => 'United States',
        'ESP' => 'Spain',
        'BRA' => 'Brazil',
        'GER' => 'Germany',
        'FRA' => 'France',
        'URU' => 'Uruguay',
        'ITA' => 'Italy',
        'ARG' => 'Argentina',
        'AUS' => 'Australia',
        'ENG' => 'England',
        'POR' => 'Portugal',
        'NED' => 'Netherlands',
        'BEL' => 'Belgium',
        'CRO' => 'Croatia',
        'SUI' => 'Switzerland',
        'DEN' => 'Denmark',
        'POL' => 'Poland',
        'SRB' => 'Serbia',
        'AUT' => 'Austria',
        'SCO' => 'Scotland',
        'NOR' => 'Norway',
        'SWE' => 'Sweden',
        'WAL' => 'Wales',
        'CZE' => 'Czechia',
        'TUR' => 'Türkiye',
        'UKR' => 'Ukraine',
        'JPN' => 'Japan',
        'KOR' => 'South Korea',
        'IRN' => 'Iran',
        'KSA' => 'Saudi Arabia',
        'QAT' => 'Qatar',
        'UZB' => 'Uzbekistan',
        'JOR' => 'Jordan',
        'MAR' => 'Morocco',
        'SEN' => 'Senegal',
        'TUN' => 'Tunisia',
        'EGY' => 'Egypt',
        'ALG' => 'Algeria',
        'GHA' => 'Ghana',
        'CIV' => "Côte d'Ivoire",
        'NGA' => 'Nigeria',
        'CMR' => 'Cameroon',
        'RSA' => 'South Africa',
        'COL' => 'Colombia',
        'ECU' => 'Ecuador',
        'PAR' => 'Paraguay',
    ];

    public static function catalog(): InMemoryTeamCatalog
    {
        $teams = [];
        foreach (self::TEAMS as $code => $name) {
            $teams[] = new Team(TeamCode::fromString($code), $name);
        }

        return new InMemoryTeamCatalog(...$teams);
    }
}
