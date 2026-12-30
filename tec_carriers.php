<?php
/**
 *  2009-2023 Show Carrier in Order
 *
 *  For support feel free to contact us on our website at https://www.tecnoacquisti.com
 *
 *  @author    Arte e Informatica <admin@arteinformatica.eu>
 *  @copyright 2009-2023 Arte e Informatica
 *  @license   MIT
 *  @version   1.0
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class Tec_carriers extends Module
{

    public function __construct()
    {
        $this->name = 'tec_carriers';
        $this->tab = 'administration';
        $this->version = '1.0.1';
        $this->author = 'Tecnoacquisti.com';
        $this->need_instance = 0;

        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Show carriers');
        $this->description = $this->l('Show carriers column in order list with search and filter capability');

        $this->ps_versions_compliancy = ['min' => '1.7', 'max' => _PS_VERSION_];
    }

    public function install()
    {
        Configuration::updateValue('TEC_CARRIERS_LIST', true);
        Configuration::updateValue('TEC_CARRIERS_TOP', true);
        Configuration::updateValue('TEC_CARRIERS_PREVIEWS', true);

        return parent::install() &&
            $this->registerHook('actionAdminControllerSetMedia') &&
            $this->registerHook('displayOrderPreview') &&
            $this->registerHook('displayAdminOrderTop') &&
            $this->registerHook('actionOrderGridQueryBuilderModifier') &&
            $this->registerHook('actionOrderGridDefinitionModifier');
    }

    public function uninstall()
    {
        Configuration::deleteByName('TEC_CARRIERS_LIST');
        Configuration::deleteByName('TEC_CARRIERS_TOP');
        Configuration::deleteByName('TEC_CARRIERS_PREVIEWS');
        return parent::uninstall();
    }

    public function getContent()
    {
        /**
         * If values have been submitted in the form, process.
         */
        $this->context->controller->addJqueryUi('ui.widget');
        $this->context->controller->addJqueryPlugin('tagify');

        $output = '';
        if (((bool)Tools::isSubmit('submitTec_carriersModule')) == true) {
            $output .= $this->postProcess();
        }

        $this->context->smarty->assign('module_dir', $this->_path);

        $output .= $this->renderForm();
        $output .= $this->context->smarty->fetch($this->local_path.'views/templates/admin/copyright.tpl');

        return $output;
    }

    protected function renderForm()
    {
        $helper = new HelperForm();

        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = $this->context->language->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);

        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitTec_carriersModule';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            .'&configure='.$this->name.'&tab_module='.$this->tab.'&module_name='.$this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $helper->tpl_vars = [
            'fields_value' => $this->getConfigFormValues(), /* Add values for your inputs */
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm([$this->getConfigForm()]);
    }

    protected function getConfigForm()
    {
        return [
            'form' => [
                'legend' => [
                    'title' => $this->l('Settings'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->l('Show in order list'),
                        'name' => 'TEC_CARRIERS_LIST',
                        'is_bool' => true,
                        'desc' => $this->l('Show carriers column in order list with search and filter capability'),
                        'values' => [
                            [
                                'id' => 'active_on',
                                'value' => true,
                                'label' => $this->l('Enabled')
                            ],
                            [
                                'id' => 'active_off',
                                'value' => false,
                                'label' => $this->l('Disabled')
                            ]
                        ],
                    ],
                    [
                            'type' => 'switch',
                            'label' => $this->l('Show carrier order preview'),
                            'name' => 'TEC_CARRIERS_PREVIEWS',
                            'is_bool' => true,
                            'desc' => $this->l('Highlights the carrier selected by the customer for the order, in the quick preview'),
                            'values' => [
                                [
                                    'id' => 'active_on',
                                    'value' => true,
                                    'label' => $this->l('Enabled')
                                ],
                                [
                                    'id' => 'active_off',
                                    'value' => false,
                                    'label' => $this->l('Disabled')
                                ]
                            ],
                        ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Highlight the carrier'),
                        'name' => 'TEC_CARRIERS_TOP',
                        'is_bool' => true,
                        'desc' => $this->l('Highlights the courier selected by the customer in order management'),
                        'values' => [
                            [
                                'id' => 'active_on',
                                'value' => true,
                                'label' => $this->l('Enabled')
                            ],
                            [
                                'id' => 'active_off',
                                'value' => false,
                                'label' => $this->l('Disabled')
                            ]
                        ],
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                ],
            ],
        ];
    }

    /**
     * Set values for the inputs.
     */
    protected function getConfigFormValues()
    {
        return [
            'TEC_CARRIERS_LIST' => Tools::getValue('TEC_CARRIERS_LIST', Configuration::get('TEC_CARRIERS_LIST')),
            'TEC_CARRIERS_TOP' => Tools::getValue('TEC_CARRIERS_TOP', Configuration::get('TEC_CARRIERS_TOP')),
            'TEC_CARRIERS_PREVIEWS' => Tools::getValue('TEC_CARRIERS_PREVIEWS', Configuration::get('TEC_CARRIERS_PREVIEWS')),
        ];
    }

    /**
     * Save form data.
     */
    protected function postProcess()
    {
        $form_values = $this->getConfigFormValues();

        foreach (array_keys($form_values) as $key) {
            Configuration::updateValue($key, Tools::getValue($key));
        }
    }




    public function hookActionOrderGridDefinitionModifier(array $params)
    {
        $active = (int)Configuration::get('TEC_CARRIERS_LIST');
        if ($active == 1) {
            $definition = $params['definition'];
            $filters = $definition->getFilters();
            $columns = $definition->getColumns();

            $newColumn = new PrestaShop\PrestaShop\Core\Grid\Column\Type\DataColumn('car_name');
            $newColumn->setName($this->l('Carriers'));
            $newColumn->setOptions([
                'field' => 'car_name',
                'clickable' => false,
                'sortable' => true,
            ]);

            $columns->addAfter('customer', $newColumn);

            $filters->add(
                (new PrestaShop\PrestaShop\Core\Grid\Filter\Filter('car_name', Symfony\Component\Form\Extension\Core\Type\TextType::class))
                    ->setAssociatedColumn('car_name')
                    ->setTypeOptions([
                        'required' => false,
                        'attr' => [
                            'placeholder' => $this->l('Search carriers'),
                        ],
                    ])
            );

            return true;
        }
    }


    public function hookActionOrderGridQueryBuilderModifier($params)
    {
        $active = (int)Configuration::get('TEC_CARRIERS_LIST');
        if ($active == 1) {
            $searchQueryBuilder = $params['search_query_builder'];
            $searchCriteria = $params['search_criteria'];
            $countQueryBuilder = $params['count_query_builder'];

            $searchQueryBuilder->addSelect('car.`name` AS `car_name`');
            $countQueryBuilder->addSelect('car.`name` AS `car_name`');

            $searchQueryBuilder->leftJoin(
                'o',
                '`' . _DB_PREFIX_ . 'carrier`',
                'car',
                'car.`id_carrier` = o.`id_carrier`'
            );

            if ('car_name' === $searchCriteria->getOrderBy()) {
                $searchQueryBuilder->andWhere('car.`name` != \'\'');
                $searchQueryBuilder->orderBy('car.`name`', $searchCriteria->getOrderWay());
            }

            foreach ($searchCriteria->getFilters() as $filterName => $filterValue) {
                if ('car_name' === $filterName) {
                    $searchQueryBuilder->andWhere('car.`name` LIKE \'%' . $filterValue . '%\'');
                    $searchQueryBuilder->setParameter('name', $filterValue);
                }
            }

            $countQueryBuilder->leftJoin(
                'o',
                '`' . _DB_PREFIX_ . 'carrier`',
                'car',
                'car.`id_carrier` = o.`id_carrier`'
            );

            if ('car_name' === $searchCriteria->getOrderBy()) {
                $countQueryBuilder->andWhere('car.`name` != \'\'');
                $countQueryBuilder->orderBy('car.`name`', $searchCriteria->getOrderWay());
            }

            foreach ($searchCriteria->getFilters() as $filterName => $filterValue) {
                if ('car_name' === $filterName) {
                    $countQueryBuilder->andWhere('car.`name` LIKE \'%' . $filterValue . '%\'');
                    $countQueryBuilder->setParameter('name', $filterValue);
                }
            }
        }
    }

    public function hookDisplayOrderPreview($params)
    {

        $id_order = $params['order_id'];

        $active = (int)Configuration::get('TEC_CARRIERS_PREVIEWS');
        $carrier = $this->getCarrier($id_order);

        $this->smarty->assign([
            'carrier_name' => $carrier['name'],
            'carrier_delay' => $carrier['delay'],
            'shipping_cost' => $carrier['shipping_cost'],
            'tracking' => $carrier['tracking']
        ]);

        if ($id_order > 0 && $active == 1) {
            return $this->display(__FILE__, 'order_previews.tpl');
        }

    }

    public function hookActionAdminControllerSetMedia()
    {

        if ($this->active) {
            $this->context->controller->addCSS($this->_path . '/views/css/carriers_bo.css', 'all');
        }

    }

        public function getCarrier($id_order) {

        if ($id_order > 0) {
           // $carrier = array();
            $shipping_cost_tax_incl = '';
            $tracking_number = '';
            $order = new Order((int) $id_order);
            $id_carrier = $order->id_carrier;
            $lang = $this->context->language->id;
            $id_shop = $this->context->shop->id;
            $sql = "SELECT `name` FROM `"._DB_PREFIX_."carrier` WHERE `id_carrier` = ".(int) $id_carrier.";";
            $name = Db::getInstance()->getValue($sql);
            $sql = "SELECT `delay` FROM `"._DB_PREFIX_."carrier_lang` WHERE `id_carrier` = ".(int) $id_carrier." AND id_lang = ".(int) $lang." AND  `id_shop` = ".(int) $id_shop.";";
            $delay = Db::getInstance()->getValue($sql);
            $sql = "SELECT `shipping_cost_tax_incl`, `tracking_number` FROM `"._DB_PREFIX_."order_carrier` WHERE `id_order` = ".(int) $id_order." AND `id_carrier` = ".(int) $id_carrier.";";
            if ($results = Db::getInstance()->ExecuteS($sql)) {
                foreach ($results as $row) {
                    $shipping_cost_tax_incl = $row['shipping_cost_tax_incl'];
                    $tracking_number = $row['tracking_number'];
                }
            }

            $carrier = [
                'name' => $name,
                'delay' => $delay,
                'shipping_cost' => $shipping_cost_tax_incl,
                'tracking' => $tracking_number
            ];

            return $carrier;
        }

    }

    public function hookDisplayAdminOrderTop()
    {
        $id_order = Tools::getValue('id_order');
        $carrier = $this->getCarrier($id_order);

        $this->smarty->assign([
            'carrier_name' => $carrier['name'],
            'carrier_delay' => $carrier['delay'],
            'shipping_cost' => $carrier['shipping_cost'],
            'tracking' => $carrier['tracking']
        ]);

        $active = (int)Configuration::get('TEC_CARRIERS_TOP');

        if ($id_order > 0 && $active == 1) {
            return $this->display(__FILE__, 'order_top.tpl');
        }
    }

}
