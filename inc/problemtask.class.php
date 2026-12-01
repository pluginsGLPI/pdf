<?php

/**
 *  -------------------------------------------------------------------------
 *  LICENSE
 *
 *  This file is part of PDF plugin for GLPI.
 *
 *  PDF is free software: you can redistribute it and/or modify
 *  it under the terms of the GNU Affero General Public License as published by
 *  the Free Software Foundation, either version 3 of the License, or
 *  (at your option) any later version.
 *
 *  PDF is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 *  GNU Affero General Public License for more details.
 *
 *  You should have received a copy of the GNU Affero General Public License
 *  along with Reports. If not, see <http://www.gnu.org/licenses/>.
 *
 * @author    Nelly Mahu-Lasson, Remi Collet, Teclib
 * @copyright Copyright (c) 2009-2022 PDF plugin team
 * @license   AGPL License 3.0 or (at your option) any later version
 * @link      https://github.com/pluginsGLPI/pdf/
 * @link      http://www.glpi-project.org/
 * @package   pdf
 * @since     2009
 *             http://www.gnu.org/licenses/agpl-3.0-standalone.html
 *  --------------------------------------------------------------------------
 */

class PluginPdfProblemTask extends PluginPdfCommon
{
    public static string $rightname = 'plugin_pdf';

    public function __construct(?CommonGLPI $obj = null)
    {
        $this->obj = ($obj ?: new ProblemTask());
    }

    public static function pdfForProblem(PluginPdfSimplePDF $pdf, Problem $job)
    {
        /** @var DBmysql $DB */
        global $DB;

        $ID = $job->getField('id');

        //////////////Tasks///////////

        $query = ['FROM' => 'glpi_problemtasks',
            'WHERE'      => ['problems_id' => $ID],
            'ORDER'      => 'date DESC'];

        $result = $DB->request($query);

        $number = count($result);

        $pdf->setColumnsSize(100);
        $title = '<b>' . ProblemTask::getTypeName($number) . '</b>';

        if ($number === 0) {
            $pdf->displayTitle(sprintf(__s('%1$s: %2$s'), $title, __s('No item to display')));
        } else {
            if ($number > $_SESSION['glpilist_limit']) {
                $title = sprintf(__s('%1$s (%2$s)'), $title, $_SESSION['glpilist_limit'] . '/' . $number);
            } else {
                $title = sprintf(__s('%1$s: %2$s'), $title, $number);
            }
            $pdf->displayTitle($title);

            $pdf->setColumnsSize(30, 10, 20, 20, 20);
            $pdf->displayTitle(
                '<i>' . __s('Type'),
                __s('Date'),
                __s('Duration'),
                __s('Writer'),
                __s('Planning') . '</i>',
            );

            foreach ($result as $id => $data) {
                $actiontime    = Html::timestampToString($data['actiontime'], false);
                $planification = '';
                if (empty($data['begin'])) {
                    if (isset($data['state'])) {
                        $planification = Planning::getState($data['state']) . '<br>';
                    }
                } else {
                    if (isset($data['state']) && $data['state']) {
                        $planification = sprintf(
                            __s('%1$s: %2$s'),
                            _x('item', 'State'),
                            Planning::getState($data['state']),
                        );
                    }
                    $planification .= '<br>' . sprintf(
                        __s('%1$s: %2$s'),
                        __s('Begin'),
                        Html::convDateTime($data['begin']),
                    );
                    $planification .= '<br>' . sprintf(
                        __s('%1$s: %2$s'),
                        __s('End'),
                        Html::convDateTime($data['end']),
                    );
                    $planification .= '<br>' . sprintf(
                        __s('%1$s: %2$s'),
                        __s('By'),
                        PluginPdfCommon::getUserNameCached($data['users_id_tech']),
                    );
                }


                $lib = $data['taskcategories_id'] ? PluginPdfCommon::getDropdownNameCached('glpi_taskcategories', $data['taskcategories_id']) : '';
                $pdf->displayLine(
                    '</b>' . Toolbox::stripTags($lib),
                    Html::convDateTime($data['date']),
                    Html::timestampToString($data['actiontime'], false),
                    Toolbox::stripTags(PluginPdfCommon::getUserNameCached($data['users_id'])),
                    Toolbox::stripTags($planification),
                    1,
                );
                $pdf->displayText(
                    '<b><i>' . sprintf(__s('%1$s: %2$s') . '</i></b>', __s('Description'), ''),
                    $data['content'],
                    1,
                );
            }
        }
        $pdf->displaySpace();
    }
}
