<template>
    <LoadingComponent :props="loading" />
    <div class="col-12">
        <div class="db-card">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">{{ $t('menu.online_orders') }}</h3>
                <div class="db-card-filter">
                    <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
                    <FilterComponent @click.prevent="handleSlide('onlineorder-filter')" />
                    <div class="dropdown-group">
                        <ExportComponent />
                        <div
                            class="dropdown-list db-card-filter-dropdown-list transition-all duration-300 scale-y-0 origin-top">
                            <PrintComponent :props="printObj" />
                            <ExcelComponent :method="xls" />
                            <PdfComponent :method="pdf" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-filter-div" id="onlineorder-filter">
                <form class="p-4 sm:p-5 mb-5" @submit.prevent="search">
                    <div class="row">
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="order_id" class="db-field-title after:hidden">{{ $t('label.order_id') }}</label>
                            <input id="order_id" v-model="props.search.order_serial_no" type="text"
                                class="db-field-control">
                        </div>

                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="searchStatus" class="db-field-title after:hidden">{{
                                $t('label.status')
                            }}</label>
                            <vue-select class="db-field-control f-b-custom-select" id="searchStatus"
                                v-model="props.search.status" :options="[
                                    { id: enums.orderStatusEnum.PENDING, name: $t('label.pending') },
                                    { id: enums.orderStatusEnum.ACCEPT, name: $t('label.accept') },
                                    { id: enums.orderStatusEnum.PREPARING, name: $t('label.preparing') },
                                    { id: enums.orderStatusEnum.PREPARED, name: $t('label.prepared') },
                                    { id: enums.orderStatusEnum.OUT_FOR_DELIVERY, name: $t('label.out_for_delivery') },
                                    { id: enums.orderStatusEnum.DELIVERED, name: $t('label.delivered') },
                                    { id: enums.orderStatusEnum.CANCELED, name: $t('label.canceled') },
                                    { id: enums.orderStatusEnum.REJECTED, name: $t('label.rejected') },
                                    { id: enums.orderStatusEnum.RETURNED, name: $t('label.returned') }
                                ]" label-by="name" value-by="id" :closeOnSelect="true" :searchable="true"
                                :clearOnClose="true" placeholder="--" search-placeholder="--" />
                        </div>

                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="user_id" class="db-field-title">
                                {{ $t("label.customer") }}
                            </label>
                            <vue-select class="db-field-control f-b-custom-select" id="user_id"
                                v-model="props.search.user_id" :options="customers" label-by="name" value-by="id"
                                :closeOnSelect="true" :searchable="true" :clearOnClose="true" placeholder="--"
                                search-placeholder="--" />
                        </div>

                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="searchStartDate" class="db-field-title after:hidden">
                                {{ $t('label.date') }}
                            </label>
                            <Datepicker hideInputIcon autoApply :enableTimePicker="false" utc="false"
                                @update:modelValue="handleDate" v-model="props.form.date" range
                                :preset-ranges="presetRanges">
                                <template #yearly="{ label, range, presetDateRange }">
                                    <span @click="presetDateRange(range)">{{ label }}</span>
                                </template>
                            </Datepicker>
                        </div>

                        <div class="col-12">
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button class="db-btn py-2 text-white bg-primary">
                                    <i class="lab lab-search-line lab-font-size-16"></i>
                                    <span>{{ $t('button.search') }}</span>
                                </button>
                                <button class="db-btn py-2 text-white bg-gray-600" @click="clear">
                                    <i class="lab lab-cross-line-2 lab-font-size-22"></i>
                                    <span>{{ $t('button.clear') }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div id="print" :dir="direction" class="p-4 sm:p-5 space-y-8">
                <!-- ORDERS SECTION -->
                <div class="border border-emerald-100 rounded-lg overflow-hidden shadow-sm bg-white">
                    <div class="flex items-center justify-between px-4 py-3 bg-emerald-50/80 border-b border-emerald-100">
                        <div class="flex items-center gap-2">
                            <i class="lab lab-check-circle-line text-emerald-600 text-lg"></i>
                            <h4 class="text-sm font-bold text-emerald-900 tracking-wide uppercase">ORDERS</h4>
                        </div>
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                            {{ realOrders.length }} {{ realOrders.length === 1 ? 'Order' : 'Orders' }}
                        </span>
                    </div>

                    <div class="db-table-responsive">
                        <table class="db-table stripe">
                            <thead class="db-table-head">
                                <tr class="db-table-head-tr">
                                    <th class="db-table-head-th">{{ $t('label.order_id') }}</th>
                                    <th class="db-table-head-th">{{ $t('label.order_type') }}</th>
                                    <th class="db-table-head-th">{{ $t('label.customer') }}</th>
                                    <th class="db-table-head-th">{{ $t('label.amount') }}</th>
                                    <th class="db-table-head-th">{{ $t('label.date') }}</th>
                                    <th class="db-table-head-th">{{ $t('label.status') }}</th>
                                    <th class="db-table-head-th hidden-print" v-if="permissionChecker('online-orders')">
                                        {{ $t('label.action') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="db-table-body" v-if="realOrders.length > 0">
                                <tr class="db-table-body-tr" v-for="order in realOrders" :key="'real-' + order.id">
                                    <td class="db-table-body-td font-medium">
                                        <router-link
                                            v-if="permissionChecker('online-orders')"
                                            :to="{ name: 'admin.order.show', params: { id: order.id } }"
                                            class="text-primary font-semibold hover:underline cursor-pointer"
                                        >
                                            {{ order.order_serial_no }}
                                        </router-link>
                                        <span v-else>
                                            {{ order.order_serial_no }}
                                        </span>
                                    </td>
                                    <td class="db-table-body-td">
                                        <span :class="orderTypeClass(order.order_type)">
                                            {{ enums.orderTypeEnumArray[order.order_type] }}
                                        </span>
                                    </td>
                                    <td class="db-table-body-td">
                                        {{ textShortener(order.customer_name, 20) }}
                                    </td>
                                    <td class="db-table-body-td">{{ order.total_amount_price }}</td>
                                    <td class="db-table-body-td">
                                        {{ order.order_datetime }}
                                    </td>
                                    <td class="db-table-body-td">
                                        <span :class="orderStatusClass(order.status)">
                                            {{ enums.orderStatusEnumArray[order.status] }}
                                        </span>
                                        <span :class="orderStatusClass(order.is_advance_order)"
                                            v-if="order.is_advance_order === enums.isAdvanceOrderEnum.YES">
                                            {{ $t('label.advance') }}
                                        </span>
                                    </td>
                                    <td class="db-table-body-td hidden-print" v-if="permissionChecker('online-orders')">
                                        <div class="flex justify-start items-center sm:items-start sm:justify-start gap-1.5">
                                            <SmIconViewComponent :link="'admin.order.show'" :id="order.id"
                                                v-if="permissionChecker('online-orders')" />
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                            <tbody class="db-table-body" v-else>
                                <tr class="db-table-body-tr">
                                    <td colspan="7" class="text-center py-6 text-gray-500 font-medium">
                                        No orders found.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- DEMO ORDERS SECTION -->
                <div class="border border-amber-200 rounded-lg overflow-hidden shadow-sm bg-white">
                    <div class="flex items-center justify-between px-4 py-3 bg-amber-50/80 border-b border-amber-200 cursor-pointer select-none" @click="isDemoCollapsed = !isDemoCollapsed">
                        <div class="flex items-center gap-2">
                            <i class="lab lab-warning-line text-amber-600 text-lg"></i>
                            <h4 class="text-sm font-bold text-amber-900 tracking-wide uppercase">DEMO ORDERS</h4>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-100 text-amber-800 border border-amber-200">
                                {{ demoOrders.length }} {{ demoOrders.length === 1 ? 'Order' : 'Orders' }}
                            </span>
                            <i :class="['lab text-amber-700 transition-transform duration-200', isDemoCollapsed ? 'lab-arrow-down-2' : 'lab-arrow-up-2']"></i>
                        </div>
                    </div>

                    <div v-show="!isDemoCollapsed" class="db-table-responsive">
                        <table class="db-table stripe">
                            <thead class="db-table-head">
                                <tr class="db-table-head-tr">
                                    <th class="db-table-head-th">{{ $t('label.order_id') }}</th>
                                    <th class="db-table-head-th">{{ $t('label.order_type') }}</th>
                                    <th class="db-table-head-th">{{ $t('label.customer') }}</th>
                                    <th class="db-table-head-th">{{ $t('label.amount') }}</th>
                                    <th class="db-table-head-th">{{ $t('label.date') }}</th>
                                    <th class="db-table-head-th">{{ $t('label.status') }}</th>
                                    <th class="db-table-head-th hidden-print" v-if="permissionChecker('online-orders')">
                                        {{ $t('label.action') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="db-table-body" v-if="demoOrders.length > 0">
                                <tr class="db-table-body-tr bg-amber-50/10" v-for="order in demoOrders" :key="'demo-' + order.id">
                                    <td class="db-table-body-td font-medium">
                                        <router-link
                                            v-if="permissionChecker('online-orders')"
                                            :to="{ name: 'admin.order.show', params: { id: order.id } }"
                                            class="text-primary font-semibold hover:underline cursor-pointer"
                                        >
                                            {{ order.order_serial_no }}
                                        </router-link>
                                        <span v-else>
                                            {{ order.order_serial_no }}
                                        </span>
                                    </td>
                                    <td class="db-table-body-td">
                                        <span :class="orderTypeClass(order.order_type)">
                                            {{ enums.orderTypeEnumArray[order.order_type] }}
                                        </span>
                                    </td>
                                    <td class="db-table-body-td">
                                        {{ textShortener(order.customer_name, 20) }}
                                    </td>
                                    <td class="db-table-body-td">{{ order.total_amount_price }}</td>
                                    <td class="db-table-body-td">
                                        {{ order.order_datetime }}
                                    </td>
                                    <td class="db-table-body-td">
                                        <span :class="orderStatusClass(order.status)">
                                            {{ enums.orderStatusEnumArray[order.status] }}
                                        </span>
                                        <span :class="orderStatusClass(order.is_advance_order)"
                                            v-if="order.is_advance_order === enums.isAdvanceOrderEnum.YES">
                                            {{ $t('label.advance') }}
                                        </span>
                                    </td>
                                    <td class="db-table-body-td hidden-print" v-if="permissionChecker('online-orders')">
                                        <div class="flex justify-start items-center sm:items-start sm:justify-start gap-1.5">
                                            <SmIconViewComponent :link="'admin.order.show'" :id="order.id"
                                                v-if="permissionChecker('online-orders')" />
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                            <tbody class="db-table-body" v-else>
                                <tr class="db-table-body-tr">
                                    <td colspan="7" class="text-center py-6 text-gray-500 font-medium">
                                        No demo orders found.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-6">
                <PaginationSMBox :pagination="pagination" :method="list" />
                <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                    <PaginationTextComponent :props="{ page: paginationPage }" />
                    <PaginationBox :pagination="pagination" :method="list" />
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import LoadingComponent from "../components/LoadingComponent";
import alertService from "../../../services/alertService";
import PaginationTextComponent from "../components/pagination/PaginationTextComponent";
import PaginationBox from "../components/pagination/PaginationBox";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import appService from "../../../services/appService";
import orderStatusEnum from "../../../enums/modules/orderStatusEnum";
import orderTypeEnum from "../../../enums/modules/orderTypeEnum";
import TableLimitComponent from "../components/TableLimitComponent";
import SmIconDeleteComponent from "../components/buttons/SmIconDeleteComponent";
import SmIconViewComponent from "../components/buttons/SmIconViewComponent";
import FilterComponent from "../components/buttons/collapse/FilterComponent";
import ExportComponent from "../components/buttons/export/ExportComponent";
import PrintComponent from "../components/buttons/export/PrintComponent";
import ExcelComponent from "../components/buttons/export/ExcelComponent";
import PdfComponent from "../components/buttons/export/PdfComponent";
import Datepicker from "@vuepic/vue-datepicker";
import "@vuepic/vue-datepicker/dist/main.css";
import { ref } from 'vue';
import { endOfMonth, endOfYear, startOfMonth, startOfYear, subMonths } from 'date-fns';
import statusEnum from "../../../enums/modules/statusEnum";
import sourceEnum from "../../../enums/modules/sourceEnum";
import isAdvanceOrderEnum from "../../../enums/modules/isAdvanceOrderEnum";
import displayModeEnum from "../../../enums/modules/displayModeEnum";

export default {
    name: "OnlineOrderListComponent",
    components: {
        TableLimitComponent,
        PaginationSMBox,
        PaginationBox,
        PaginationTextComponent,
        LoadingComponent,
        SmIconDeleteComponent,
        SmIconViewComponent,
        FilterComponent,
        ExportComponent,
        PrintComponent,
        ExcelComponent,
        PdfComponent,
        Datepicker
    },
    setup() {
        const date = ref();

        const presetRanges = ref([
            { label: 'Today', range: [new Date(), new Date()] },
            { label: 'This month', range: [startOfMonth(new Date()), endOfMonth(new Date())] },
            {
                label: 'Last month',
                range: [startOfMonth(subMonths(new Date(), 1)), endOfMonth(subMonths(new Date(), 1))],
            },
            { label: 'This year', range: [startOfYear(new Date()), endOfYear(new Date())] },
            {
                label: 'This year (slot)',
                range: [startOfYear(new Date()), endOfYear(new Date())],
                slot: 'yearly',
            },
        ]);

        return {
            date,
            presetRanges,
        }
    },
    data() {
        return {
            isDemoCollapsed: true,
            loading: {
                isActive: false
            },
            enums: {
                orderStatusEnum: orderStatusEnum,
                orderTypeEnum: orderTypeEnum,
                isAdvanceOrderEnum: isAdvanceOrderEnum,
                orderStatusEnumArray: {
                    [orderStatusEnum.PENDING]: this.$t("label.pending"),
                    [orderStatusEnum.ACCEPT]: this.$t("label.accept"),
                    [orderStatusEnum.PREPARING]: this.$t("label.preparing"),
                    [orderStatusEnum.PREPARED]: this.$t("label.prepared"),
                    [orderStatusEnum.OUT_FOR_DELIVERY]: this.$t("label.out_for_delivery"),
                    [orderStatusEnum.DELIVERED]: this.$t("label.delivered"),
                    [orderStatusEnum.CANCELED]: this.$t("label.canceled"),
                    [orderStatusEnum.REJECTED]: this.$t("label.rejected"),
                    [orderStatusEnum.RETURNED]: this.$t("label.returned")
                },
                orderTypeEnumArray: {
                    [orderTypeEnum.DELIVERY]: this.$t("label.delivery"),
                    [orderTypeEnum.TAKEAWAY]: this.$t("label.takeaway")
                }
            },
            printLoading: true,
            printObj: {
                id: "print",
                popTitle: this.$t("menu.online_orders"),
            },
            props: {
                form: {
                    date: null,
                },
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: 'id',
                    order_by: "desc",
                    order_serial_no: "",
                    user_id: null,
                    excepts: orderTypeEnum.POS + '|' + orderTypeEnum.DINING_TABLE,
                    exceptSource: sourceEnum.POS,
                    status: null,
                    from_date: "",
                    to_date: "",
                }
            }
        }
    },
    mounted() {
        this.list();
        this.$store.dispatch('user/lists', {
            order_column: 'id',
            order_type: 'asc',
            status: statusEnum.ACTIVE
        });
    },
    computed: {
        orders: function () {
            return this.$store.getters['onlineOrder/lists'];
        },
        realOrders: function () {
            return this.orders.filter(order => !this.isDemoOrder(order));
        },
        demoOrders: function () {
            return this.orders.filter(order => this.isDemoOrder(order));
        },
        customers: function () {
            return this.$store.getters['user/lists'];
        },
        pagination: function () {
            return this.$store.getters['onlineOrder/pagination'];
        },
        paginationPage: function () {
            return this.$store.getters['onlineOrder/page'];
        },
        direction: function () {
            return this.$store.getters['frontendLanguage/show'].display_mode === displayModeEnum.RTL ? 'rtl' : 'ltr';
        },
    },
    methods: {
        isDemoOrder: function (order) {
            const customerName = (order.customer_name || '').toLowerCase();
            const isMarkedDemo = customerName.includes('[demo]') || customerName.includes('demo customer');

            let hasTestProduct = false;
            if (order.order_items && Array.isArray(order.order_items)) {
                hasTestProduct = order.order_items.some(item => {
                    const itemName = (item.item_name || item.name || '').toLowerCase();
                    return itemName.includes('test');
                });
            }
            return isMarkedDemo || hasTestProduct;
        },
        permissionChecker(e) {
            return appService.permissionChecker(e);
        },
        orderTypeClass: function (orderType) {
            if (orderType === orderTypeEnum.TAKEAWAY) {
                return "db-table-badge text-blue-600 bg-blue-100";
            } else if (orderType === orderTypeEnum.DELIVERY) {
                return "db-table-badge text-green-600 bg-green-100";
            } else {
                return "db-table-badge text-gray-600 bg-gray-100";
            }
        },
        statusClass: function (status) {
            return appService.statusClass(status);
        },
        orderStatusClass: function (status) {
            return appService.orderStatusClass(status);
        },
        textShortener: function (text, number = 30) {
            return appService.textShortener(text, number);
        },
        handleSlide: function (id) {
            return appService.handleSlide(id);
        },
        search: function () {
            this.list();
        },
        handleDate: function (e) {
            if (e) {
                this.props.search.from_date = e[0];
                this.props.search.to_date = e[1];
            } else {
                this.props.form.date = null;
                this.props.search.from_date = null;
                this.props.search.to_date = null;
            }
        },
        clear: function () {
            this.props.search.paginate = 1;
            this.props.search.page = 1;
            this.props.search.order_by = "desc";
            this.props.search.order_serial_no = "";
            this.props.search.status = null;
            this.props.search.excepts = orderTypeEnum.POS + '|' + orderTypeEnum.DINING_TABLE;
            this.props.search.from_date = "";
            this.props.search.to_date = "";
            this.props.search.user_id = null;
            this.props.form.date = null;
            this.list();
        },
        list: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store.dispatch('onlineOrder/lists', this.props.search).then(res => {
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
            });
        },
        xls: function () {
            this.loading.isActive = true;
            this.$store.dispatch("onlineOrder/export", this.props.search).then((res) => {
                this.loading.isActive = false;
                const blob = new Blob([res.data], {
                    type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
                });
                const link = document.createElement("a");
                link.href = URL.createObjectURL(blob);
                link.download = this.$t("menu.online_orders");
                link.click();
                URL.revokeObjectURL(link.href);
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response.data.message);
            });
        },
        pdf: function () {
            this.loading.isActive = true;
            this.$store.dispatch("onlineOrder/pdf", this.props.search).then((res) => {
                this.loading.isActive = false;
                const blob = new Blob([res.data]);
                const link = document.createElement("a");
                link.href = URL.createObjectURL(blob);
                link.download = this.$t("menu.online_orders") + ".pdf";
                link.click();
                URL.revokeObjectURL(link.href);
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response.data.message);
            });
        }
    }
}
</script>

<style scoped>
@media print {
    .hidden-print {
        display: none !important;
    }
}
</style>