<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Product;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Sample products, also the data of the API tests: names, codes and net prices from the main page of
 * sklep.delta.poznan.pl; the stock is made up, with one product out of stock and one with the last piece.
 */
final class AppFixtures extends Fixture
{
    /** name, SKU, net price in grosze, stock */
    private const array PRODUCTS = [
        ['SEJF NA KLUCZE BOX-KEY-V2 RED EAGLE', 'BOX-KEY-V2', 4373, 15],
        ['BEZPRZEWODOWY MOST WI-FI DS-3WF1000-EI-2N/P 2.4 GHz Hikvision', 'DS-3WF1000-EI-2N/P', 63100, 1],
        ['SWITCH POE DS-3E1520P-EI 16-PORTOWY + 2X UPLINK + 2X SFP Hikvision', 'DS-3E1520P-EI', 181200, 4],
        ['ZESTAW BITÓW KD10473 14 SZT. 1/4"', 'KD10473', 1649, 40],
        ['MIERNIK UNIWERSALNY KD11297 Kraft&Dele', 'KD11297', 3551, 12],
        ['KĄTOMIERZ CYFROWY KD3560 4 X 90 ° Kraft&Dele', 'KD3560', 5580, 8],
        ['KĄTOMIERZ ELEKTRYCZNY Z POZIOMICĄ KD3561 40 cm, 0 ° ... 225 ° Kraft&Dele', 'KD3561', 6848, 0],
        ['RAMKA PODTYNKOWA CDN-PPT-S2 ACO', 'CDN-PPT-S2', 14400, 6],
        ['KAMERA IP TC-C36XN 2ENA-28 Spark Series - 6 Mpx 2.8 mm TIANDY', 'TC-C36XN 2ENA-28', 55400, 10],
        ['KAMERA IP TC-C36QN 2ENA-28 Spark Series 6 Mpx 2.8 mm TIANDY', 'TC-C36QN 2ENA-28', 55400, 10],
        ['KAMERA IP TC-C320N 1CNB-28 Analog Killer - 1080p 2.8 mm TIANDY', 'TC-C320N 1CNB-28', 20300, 25],
        ['KAMERA IP TC-C34UV 3FRB-4 Color Maker Polar Day - 4 Mpx 4 mm TIANDY', 'TC-C34UV 3FRB-4', 88900, 5],
        ['KAMERA IP TC-C34US 2GTB-2812 SK Series - 4 Mpx - MOTOZOOM TIANDY', 'TC-C34US 2GTB-2812', 100400, 3],
        ['KAMERA IP TC-C34UV 3MRC-4 Lite Series - 4 Mpx 4 mm TIANDY', 'TC-C34UV 3MRC-4', 107100, 7],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::PRODUCTS as [$name, $sku, $netPrice, $stock]) {
            $manager->persist(new Product($name, $sku, $netPrice, $stock));
        }

        $manager->flush();
    }
}
