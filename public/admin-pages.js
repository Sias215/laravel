(function () {
    const { esc, request, fetchAll, download, notify, cents } = window.Admin;

    const feeTypes = { house: '房屋', vehicle: '车辆', storefront: '门面房' };
    const chargeMethods = { area: '按面积', fixed: '固定金额', electric: '按电表差额', water: '按水表差额' };
    const chargeMethodsByType = {
        house: ['area', 'electric', 'water'],
        storefront: ['area'],
        vehicle: ['fixed'],
    };
    const unitPriceLabels = { area: '单价（元/平方米）', electric: '单价（元/度）', water: '单价（元/吨）' };
    const payMethods = { cash: '现金', wechat: '微信', alipay: '支付宝', bank: '银行转账', cs_wechat: '客服微信', card: '刷卡', corporate: '公户', other: '其他' };

    function statusText(status) {
        const enabled = Number(status) === 1;
        return `<span class="${enabled ? 'fi-badge-success' : 'fi-badge-gray'}">${enabled ? '启用' : '停用'}</span>`;
    }

    function yesNo(value) {
        return `<span class="${value ? 'fi-badge-success' : 'fi-badge-gray'}">${value ? '是' : '否'}</span>`;
    }

    function formatAmount(value) {
        const number = Number(value);
        const amount = Number.isFinite(number) ? Math.abs(number) : 0;
        const sign = number < 0 ? '-' : '';
        let scaled = amount;
        let unit = '元';
        if (amount >= 10000) {
            scaled = amount / 10000;
            unit = '万';
        } else if (amount >= 1000) {
            scaled = amount / 1000;
            unit = '千';
        }
        return sign + scaled.toFixed(2) + unit;
    }

    function emptyRow(cols, text) {
        return `<tr><td class="fi-empty" colspan="${cols}">${text}</td></tr>`;
    }

    function can(permission) {
        return window.Admin.can ? window.Admin.can(permission) : false;
    }

    function actions(editAttr, editId, deleteAttr, deleteId, module) {
        const edit = can(module + '.update') ? `<button type="button" class="fi-btn fi-btn-gray" ${editAttr}="${editId}">编辑</button>` : '';
        const remove = can(module + '.delete') ? `<button type="button" class="fi-btn fi-btn-danger" ${deleteAttr}="${deleteId}">删除</button>` : '';
        if (!edit && !remove) return '';
        return `<div class="flex justify-end gap-2">${edit}${remove}</div>`;
    }

    function formData(form) {
        return Object.fromEntries(new FormData(form).entries());
    }

    function pager(element, pagination, load) {
        element.innerHTML = '';
        const info = document.createElement('span');
        info.textContent = '第 ' + pagination.current_page + ' / ' + pagination.last_page + ' 页，共 ' + pagination.total + ' 条';
        const prev = document.createElement('button');
        prev.type = 'button';
        prev.className = 'fi-btn fi-btn-gray';
        prev.textContent = '上一页';
        prev.disabled = pagination.current_page <= 1;
        prev.addEventListener('click', () => load(pagination.current_page - 1));
        const next = document.createElement('button');
        next.type = 'button';
        next.className = 'fi-btn fi-btn-gray';
        next.textContent = '下一页';
        next.disabled = pagination.current_page >= pagination.last_page;
        next.addEventListener('click', () => load(pagination.current_page + 1));
        element.className = 'flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 px-4 py-3 text-sm text-gray-500';
        element.append(prev, info, next);
    }

    function bindModal(dialog) {
        if (!dialog) return;
        dialog.querySelectorAll('[data-close-modal]').forEach((button) => {
            button.addEventListener('click', () => dialog.close());
        });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    }

    function buildingPayload(form) {
        const body = formData(form);
        body.total_floors = Number(body.total_floors);
        body.status = Number(body.status);
        const id = body.id || '';
        delete body.id;
        return { body, id };
    }

    async function saveBuilding(form) {
        const { body, id } = buildingPayload(form);
        await request('/api/admin/buildings' + (id ? '/' + id : ''), {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(body),
        });
        return id;
    }

    async function buildings() {
        const table = document.querySelector('#building-table tbody');
        const pagerBox = document.getElementById('building-pager');
        const form = document.getElementById('building-form');
        const dialog = document.getElementById('building-modal');
        let page = 1;
        bindModal(dialog);

        async function load(nextPage) {
            page = nextPage || page;
            const keyword = document.getElementById('building-keyword').value.trim();
            const payload = await request('/api/admin/buildings?per_page=15&page=' + page + '&keyword=' + encodeURIComponent(keyword));
            table.innerHTML = payload.data.list.map((item) => `
                <tr>
                    <td>${esc(item.name)}</td>
                    <td>${esc(item.code || '—')}</td>
                    <td>${esc(item.total_floors)}</td>
                    <td>${statusText(item.status)}</td>
                    <td>${actions('data-edit-building', item.id, 'data-delete-building', item.id, 'buildings')}</td>
                </tr>
            `).join('') || emptyRow(5, '还没有楼栋');
            table.querySelectorAll('[data-edit-building]').forEach((button) => {
                button.addEventListener('click', () => {
                    const item = payload.data.list.find((row) => String(row.id) === button.dataset.editBuilding);
                    form.id.value = item.id;
                    form.name.value = item.name;
                    form.code.value = item.code || '';
                    form.total_floors.value = item.total_floors;
                    form.remark.value = item.remark || '';
                    form.status.value = item.status;
                    dialog.showModal();
                });
            });
            table.querySelectorAll('[data-delete-building]').forEach((button) => {
                button.addEventListener('click', async () => {
                    if (!window.confirm('删除这个楼栋？')) return;
                    try {
                        await request('/api/admin/buildings/' + button.dataset.deleteBuilding, { method: 'DELETE' });
                        notify('楼栋已删除');
                        await load(page);
                    } catch (error) {
                        notify(error.message, true);
                    }
                });
            });
            pager(pagerBox, payload.data.pagination, load);
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                await saveBuilding(form);
                dialog.close();
                notify('楼栋已更新');
                await load(page);
            } catch (error) {
                notify(error.message, true);
            }
        });

        document.getElementById('building-search').addEventListener('click', () => load(1).catch((error) => notify(error.message, true)));
        await load(1);
    }

    async function buildingCreate() {
        const form = document.getElementById('building-form');
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                await saveBuilding(form);
                notify('楼栋已新增');
                window.location.assign('/admin/buildings');
            } catch (error) {
                notify(error.message, true);
            }
        });
    }

    async function fillBuildingOptions() {
        const buildings = await fetchAll('/api/admin/buildings');
        document.querySelectorAll('[data-building-options]').forEach((select) => {
            const current = select.value;
            const placeholder = select.dataset.placeholder || '全部楼栋';
            select.innerHTML = `<option value="">${esc(placeholder)}</option>` + buildings.map((item) => `<option value="${item.id}">${esc(item.code ? item.name + '（' + item.code + '）' : item.name)}</option>`).join('');
            select.value = current;
        });
        return buildings;
    }

    function housePayload(form) {
        const body = formData(form);
        ['building_id', 'floor', 'status'].forEach((key) => { body[key] = Number(body[key]); });
        ['area', 'electric_meter', 'water_meter', 'latest_electric_meter', 'latest_water_meter'].forEach((key) => {
            body[key] = body[key] === '' ? null : Number(body[key]);
        });
        ['community_code', 'room_code', 'owner_name', 'owner_phone', 'move_in_date', 'valid_until', 'house_type', 'storage_room_no', 'parking_space_no'].forEach((key) => {
            if (body[key] === '') body[key] = null;
        });
        const id = body.id || '';
        delete body.id;
        return { body, id };
    }

    function textOrDash(value) {
        return value === null || value === undefined || value === '' ? '—' : esc(value);
    }

    async function saveHouse(form) {
        const { body, id } = housePayload(form);
        await request('/api/admin/houses' + (id ? '/' + id : ''), {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(body),
        });
        return id;
    }

    async function houses() {
        const table = document.querySelector('#house-table tbody');
        const pagerBox = document.getElementById('house-pager');
        const form = document.getElementById('house-form');
        const dialog = document.getElementById('house-modal');
        let page = 1;
        bindModal(dialog);
        await fillBuildingOptions();

        async function loadUnits() {
            const buildingId = document.getElementById('house-building-filter').value;
            const select = document.getElementById('house-unit-filter');
            const current = select.value;
            const params = new URLSearchParams();
            if (buildingId) params.set('building_id', buildingId);
            const payload = await request('/api/admin/houses/units?' + params.toString());
            select.innerHTML = '<option value="">全部单元</option>' + (payload.data || []).map((unit) => `<option value="${esc(unit)}">${esc(unit)}</option>`).join('');
            select.value = [...select.options].some((option) => option.value === current) ? current : '';
        }

        function houseParams(pageNumber) {
            const field = document.getElementById('house-search-field').value || 'owner_name';
            const params = new URLSearchParams({
                building_id: document.getElementById('house-building-filter').value,
                unit: document.getElementById('house-unit-filter').value,
            });
            const keyword = document.getElementById('house-keyword').value.trim();
            if (keyword) params.set(field, keyword);
            if (pageNumber) {
                params.set('per_page', '15');
                params.set('page', String(pageNumber));
            }
            return params;
        }

        async function load(nextPage) {
            page = nextPage || page;
            const params = houseParams(page);
            const payload = await request('/api/admin/houses?' + params.toString());
            table.innerHTML = payload.data.list.map((item) => `
                <tr>
                    <td>${textOrDash(item.community_code)}</td>
                    <td>${esc(item.building ? item.building.name : '')}</td>
                    <td>${esc(item.unit)}</td>
                    <td>${esc(item.room_number)}</td>
                    <td>${textOrDash(item.room_code)}</td>
                    <td>${textOrDash(item.owner_name)}</td>
                    <td>${textOrDash(item.owner_phone)}</td>
                    <td>${esc(item.area)}</td>
                    <td>${textOrDash(item.storage_room_no)}</td>
                    <td>${textOrDash(item.parking_space_no)}</td>
                    <td>${textOrDash(item.move_in_date)}</td>
                    <td>${textOrDash(item.valid_until)}</td>
                    <td>${textOrDash(item.electric_meter)}</td>
                    <td>${textOrDash(item.water_meter)}</td>
                    <td>${textOrDash(item.latest_electric_meter)}</td>
                    <td>${textOrDash(item.latest_water_meter)}</td>
                    <td>${statusText(item.status)}</td>
                    <td>${actions('data-edit-house', item.id, 'data-delete-house', item.id, 'houses')}</td>
                </tr>
            `).join('') || emptyRow(18, '还没有房屋');
            table.querySelectorAll('[data-edit-house]').forEach((button) => {
                button.addEventListener('click', () => {
                    const item = payload.data.list.find((row) => String(row.id) === button.dataset.editHouse);
                    form.id.value = item.id;
                    form.building_id.value = item.building_id;
                    form.community_code.value = item.community_code || '';
                    form.room_code.value = item.room_code || '';
                    form.unit.value = item.unit;
                    form.floor.value = item.floor;
                    form.room_number.value = item.room_number;
                    form.area.value = item.area;
                    form.owner_name.value = item.owner_name || '';
                    form.owner_phone.value = item.owner_phone || '';
                    form.move_in_date.value = item.move_in_date || '';
                    form.valid_until.value = item.valid_until || '';
                    form.electric_meter.value = item.electric_meter ?? '';
                    form.water_meter.value = item.water_meter ?? '';
                    form.latest_electric_meter.value = item.latest_electric_meter ?? '';
                    form.latest_water_meter.value = item.latest_water_meter ?? '';
                    form.house_type.value = item.house_type || '';
                    form.storage_room_no.value = item.storage_room_no || '';
                    form.parking_space_no.value = item.parking_space_no || '';
                    form.status.value = item.status;
                    dialog.showModal();
                });
            });
            table.querySelectorAll('[data-delete-house]').forEach((button) => {
                button.addEventListener('click', async () => {
                    if (!window.confirm('删除这个房屋？')) return;
                    try {
                        await request('/api/admin/houses/' + button.dataset.deleteHouse, { method: 'DELETE' });
                        notify('房屋已删除');
                        await load(page);
                    } catch (error) {
                        notify(error.message, true);
                    }
                });
            });
            pager(pagerBox, payload.data.pagination, load);
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                await saveHouse(form);
                dialog.close();
                notify('房屋已更新');
                await load(page);
            } catch (error) {
                notify(error.message, true);
            }
        });

        document.getElementById('house-building-filter').addEventListener('change', () => {
            loadUnits().catch((error) => notify(error.message, true));
        });
        document.getElementById('house-search-field').addEventListener('change', () => {
            const select = document.getElementById('house-search-field');
            document.getElementById('house-keyword').placeholder = select.options[select.selectedIndex].text;
        });
        document.getElementById('house-search').addEventListener('click', () => load(1));
        document.getElementById('house-export').addEventListener('click', async () => {
            try {
                await download('/api/admin/houses/export?' + houseParams().toString(), '房屋列表.xlsx');
            } catch (error) {
                notify(error.message, true);
            }
        });
        document.getElementById('house-template').addEventListener('click', async () => {
            try {
                await download('/api/admin/houses/import-template', '房间客户资料导入模板.xlsx');
            } catch (error) {
                notify(error.message, true);
            }
        });
        document.getElementById('house-import').addEventListener('change', async (event) => {
            const file = event.target.files && event.target.files[0];
            event.target.value = '';
            if (!file) return;
            const body = new FormData();
            body.append('file', file);
            try {
                const response = await fetch('/api/admin/houses/import', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        Authorization: 'Bearer ' + localStorage.getItem('admin_token'),
                    },
                    body,
                });
                if (response.status === 401) {
                    localStorage.removeItem('admin_token');
                    window.location.replace('/admin/login');
                    return;
                }
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(payload.message || '导入失败');
                const data = payload.data || {};
                const summary = `导入完成：新增 ${data.created || 0}，更新 ${data.updated || 0}，新建楼栋 ${data.buildings_created || 0}，失败 ${data.failed || 0}`;
                const details = (data.errors || []).slice(0, 3).map((item) => `第 ${item.row} 行${item.message}`).join('；');
                notify(details ? summary + '。' + details : summary, (data.failed || 0) > 0 && !(data.created || data.updated));
                await fillBuildingOptions();
                await loadUnits();
                await load(1);
            } catch (error) {
                notify(error.message, true);
            }
        });
        await loadUnits();
        await load(1);
    }

    async function houseCreate() {
        const form = document.getElementById('house-form');
        await fillBuildingOptions();
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                await saveHouse(form);
                notify('房屋已新增');
                window.location.assign('/admin/houses');
            } catch (error) {
                notify(error.message, true);
            }
        });
    }

    function bindFeeAmount(form) {
        function toggle() {
            const methods = chargeMethodsByType[form.type.value] || ['area'];
            const current = methods.includes(form.charge_method.value) ? form.charge_method.value : methods[0];
            form.charge_method.innerHTML = methods.map((method) => `<option value="${method}">${chargeMethods[method]}</option>`).join('');
            form.charge_method.value = current;
            const fixed = current === 'fixed';
            form.querySelector('[data-unit-price]').hidden = fixed;
            form.querySelector('[data-fixed-amount]').hidden = !fixed;
            const priceLabel = form.querySelector('[data-unit-price]');
            if (priceLabel && unitPriceLabels[current]) {
                priceLabel.childNodes[0].textContent = unitPriceLabels[current];
            }
        }
        form.type.addEventListener('change', toggle);
        form.charge_method.addEventListener('change', toggle);
        toggle();
        return toggle;
    }

    function feePayload(form) {
        const idInput = form.querySelector('[name="id"]');
        const fixed = form.charge_method.value === 'fixed';
        return {
            id: idInput ? idInput.value : '',
            body: {
                name: form.name.value.trim(),
                type: form.type.value,
                charge_method: form.charge_method.value,
                unit_price: fixed ? null : Number(form.unit_price.value),
                fixed_amount: fixed ? Number(form.fixed_amount.value) : null,
                status: Number(form.status.value),
            },
        };
    }

    async function saveFee(form) {
        const { id, body } = feePayload(form);
        await request('/api/admin/fee-standards' + (id ? '/' + id : ''), {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(body),
        });
        return id;
    }

    async function fees() {
        const table = document.querySelector('#fee-table tbody');
        const form = document.getElementById('fee-form');
        const dialog = document.getElementById('fee-modal');
        const toggleAmount = bindFeeAmount(form);
        let page = 1;
        bindModal(dialog);

        async function load(nextPage) {
            page = nextPage || page;
            const keyword = document.getElementById('fee-keyword').value.trim();
            const payload = await request('/api/admin/fee-standards?per_page=15&page=' + page + '&keyword=' + encodeURIComponent(keyword));
            table.innerHTML = payload.data.list.map((item) => `
                <tr>
                    <td>${esc(item.name)}</td>
                    <td>${esc(feeTypes[item.type] || item.type)}</td>
                    <td>${esc(chargeMethods[item.charge_method] || item.charge_method)}</td>
                    <td>${esc(item.charge_method === 'fixed' ? item.fixed_amount : item.unit_price)}</td>
                    <td>${statusText(item.status)}</td>
                    <td>${actions('data-edit-fee', item.id, 'data-delete-fee', item.id, 'fee_standards')}</td>
                </tr>
            `).join('') || emptyRow(6, '还没有收费标准');
            table.querySelectorAll('[data-edit-fee]').forEach((button) => {
                button.addEventListener('click', () => {
                    const item = payload.data.list.find((row) => String(row.id) === button.dataset.editFee);
                    form.id.value = item.id;
                    form.name.value = item.name;
                    form.type.value = item.type;
                    form.charge_method.value = item.charge_method;
                    form.unit_price.value = item.unit_price || '';
                    form.fixed_amount.value = item.fixed_amount || '';
                    form.status.value = item.status;
                    toggleAmount();
                    dialog.showModal();
                });
            });
            table.querySelectorAll('[data-delete-fee]').forEach((button) => {
                button.addEventListener('click', async () => {
                    if (!window.confirm('删除这个收费标准？')) return;
                    try {
                        await request('/api/admin/fee-standards/' + button.dataset.deleteFee, { method: 'DELETE' });
                        notify('收费标准已删除');
                        await load(page);
                    } catch (error) {
                        notify(error.message, true);
                    }
                });
            });
            pager(document.getElementById('fee-pager'), payload.data.pagination, load);
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                await saveFee(form);
                dialog.close();
                notify('收费标准已更新');
                await load(page);
            } catch (error) {
                notify(error.message, true);
            }
        });

        document.getElementById('fee-search').addEventListener('click', () => load(1));
        await load(1);
    }

    async function feeCreate() {
        const form = document.getElementById('fee-form');
        bindFeeAmount(form);
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                await saveFee(form);
                notify('收费标准已新增');
                window.location.assign('/admin/fee-standards');
            } catch (error) {
                notify(error.message, true);
            }
        });
    }

    async function paymentOrders() {
        const table = document.querySelector('#order-table tbody');
        const pagerBox = document.getElementById('order-pager');
        const summaryStandard = document.getElementById('summary-standard');
        const ordersStandard = document.getElementById('orders-standard');
        const summaryMonth = document.getElementById('summary-month');
        const ordersStart = document.getElementById('orders-start');
        const ordersEnd = document.getElementById('orders-end');
        let page = 1;
        let status = 'unpaid';
        let summaryReady = false;

        function markStatus(next) {
            status = next;
            document.getElementById('orders-unpaid').className = 'fi-btn ' + (status === 'unpaid' ? 'fi-btn-primary' : 'fi-btn-gray');
            document.getElementById('orders-paid').className = 'fi-btn ' + (status === 'paid' ? 'fi-btn-primary' : 'fi-btn-gray');
        }

        if (!summaryMonth.value) {
            const now = new Date();
            summaryMonth.value = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
        }

        async function loadSummary() {
            const params = new URLSearchParams();
            const period = summaryMonth.value;
            if (period) {
                const [year, month] = period.split('-');
                params.set('year', year);
                params.set('month', String(Number(month)));
            }
            if (summaryReady && summaryStandard.value) {
                params.set('fee_standard_id', summaryStandard.value);
            }
            const payload = await request('/api/admin/payment-orders/summary?' + params.toString());
            const data = payload.data;
            if (!summaryReady) {
                const options = (data.standards || []).map((item) => `<option value="${esc(item.id)}">${esc(item.name)}</option>`).join('') || '<option value="">暂无收费标准</option>';
                summaryStandard.innerHTML = options;
                ordersStandard.innerHTML = options;
                if (data.fee_standard_id) ordersStandard.value = String(data.fee_standard_id);
                summaryReady = true;
            }
            if (data.fee_standard_id) summaryStandard.value = String(data.fee_standard_id);
            summaryMonth.value = data.year + '-' + String(data.month).padStart(2, '0');
            document.getElementById('summary-cutoff').textContent = data.cutoff_date || '统计日';
            document.getElementById('summary-receivable').textContent = formatAmount(data.receivable_amount);
            document.getElementById('summary-received').textContent = formatAmount(data.received_amount);
            document.getElementById('summary-arrears').textContent = formatAmount(data.arrears_amount);
        }

        function orderParams(pageNumber) {
            const start = ordersStart.value;
            const end = ordersEnd.value;
            if ((start && !end) || (!start && end)) {
                notify('请同时选择开始和结束日期', true);
                return null;
            }
            if (start && end && end < start) {
                notify('结束日期不能早于开始日期', true);
                return null;
            }
            const params = new URLSearchParams({
                status,
                type: document.getElementById('orders-type').value,
            });
            if (start && end) {
                params.set('start_date', start);
                params.set('end_date', end);
            }
            if (pageNumber) {
                params.set('per_page', '15');
                params.set('page', String(pageNumber));
            }
            if (ordersStandard.value) params.set('fee_standard_id', ordersStandard.value);
            return params;
        }

        async function load(nextPage) {
            page = nextPage || page;
            const params = orderParams(page);
            if (!params) return;
            const payload = await request('/api/admin/payment-orders?' + params.toString());
            const statusText = { unpaid: '未缴费', paid: '已缴费' };
            table.innerHTML = payload.data.list.map((item) => {
                const print = item.status === 'paid'
                    ? `<button type="button" class="fi-btn fi-btn-gray" data-print-order="${item.id}">打印</button>`
                    : '';
                const remove = item.status === 'paid' && can('payments.delete')
                    ? `<button type="button" class="fi-btn fi-btn-danger" data-void-order="${item.id}">删除</button>`
                    : '';
                return `
                <tr>
                    <td>${esc(item.subject_type_label)}</td>
                    <td>${esc(item.subject_label || '—')}</td>
                    <td>${textOrDash(item.name)}</td>
                    <td>${esc(item.fee_name)}</td>
                    <td>${esc(item.validity_label || '—')}</td>
                    <td>${esc(item.amount)}</td>
                    <td>${esc(statusText[item.status] || item.status)}</td>
                    <td>${textOrDash(item.paid_at)}</td>
                    <td><div class="flex flex-wrap gap-2">${print}${remove}</div></td>
                </tr>
            `;
            }).join('') || emptyRow(9, status === 'paid' ? '还没有已缴费订单' : '还没有未缴费订单');
            table.querySelectorAll('[data-print-order]').forEach((button) => {
                button.addEventListener('click', () => {
                    printOrder(button).catch((error) => notify(error.message, true));
                });
            });
            table.querySelectorAll('[data-void-order]').forEach((button) => {
                button.addEventListener('click', async () => {
                    if (!window.confirm('删除后这笔缴费会变为无效，有效期会退回缴费前。只能删除该对象最近一条。确定删除？')) return;
                    try {
                        await request('/api/admin/payment-orders/' + button.dataset.voidOrder, { method: 'DELETE' });
                        notify('已恢复原有效期');
                        await Promise.all([load(page), loadSummary()]);
                    } catch (error) {
                        notify(error.message, true);
                    }
                });
            });
            pager(pagerBox, payload.data.pagination, load);
        }

        document.getElementById('orders-unpaid').addEventListener('click', () => {
            markStatus('unpaid');
            load(1).catch((error) => notify(error.message, true));
        });
        document.getElementById('orders-paid').addEventListener('click', () => {
            markStatus('paid');
            load(1).catch((error) => notify(error.message, true));
        });
        document.getElementById('orders-search').addEventListener('click', () => load(1).catch((error) => notify(error.message, true)));
        document.getElementById('orders-export').addEventListener('click', async () => {
            const params = orderParams();
            if (!params) return;
            try {
                await download('/api/admin/payment-orders/export?' + params.toString(), '缴费账单.xlsx');
            } catch (error) {
                notify(error.message, true);
            }
        });
        document.getElementById('summary-search').addEventListener('click', () => loadSummary().catch((error) => notify(error.message, true)));

        const printFrame = document.getElementById('order-print-frame');
        let printUrl = '';

        async function printOrder(button) {
            button.disabled = true;
            try {
                const payload = await request('/api/admin/payment-orders/' + button.dataset.printOrder + '/print', { method: 'POST' });
                const response = await fetch(payload.data.receipt_url, {
                    headers: { Authorization: 'Bearer ' + localStorage.getItem('admin_token') },
                });
                if (response.status === 401) {
                    localStorage.removeItem('admin_token');
                    window.location.replace('/admin/login');
                    return;
                }
                if (!response.ok) {
                    const body = await response.json().catch(() => ({}));
                    throw new Error(body.message || '收据加载失败');
                }
                const blob = await response.blob();
                if (printUrl) URL.revokeObjectURL(printUrl);
                printUrl = URL.createObjectURL(blob);
                await new Promise((resolve) => {
                    let settled = false;
                    const done = () => {
                        if (settled) return;
                        settled = true;
                        resolve();
                    };
                    printFrame.onload = () => window.setTimeout(done, 400);
                    printFrame.src = printUrl;
                    window.setTimeout(done, 2000);
                });
                if (printFrame.contentWindow) {
                    printFrame.contentWindow.focus();
                    printFrame.contentWindow.print();
                }
            } finally {
                button.disabled = false;
            }
        }

        await loadSummary();
        await load(1);
    }

    async function payments() {
        const typeInput = document.getElementById('pay-type');
        const results = document.getElementById('subject-results');
        const billsBox = document.getElementById('unpaid-bills');
        const payable = document.getElementById('pay-payable');
        const amount = document.getElementById('pay-amount');
        const filters = {
            house: document.getElementById('pay-filters-house'),
            storefront: document.getElementById('pay-filters-storefront'),
            vehicle: document.getElementById('pay-filters-vehicle'),
        };
        let subjectId = null;
        let subjectValidUntil = null;
        let receiptUrl = '';
        let receiptName = '';
        let pdfJsPromise = null;
        let periodTouched = false;
        let quoteSeq = 0;
        let quotePromise = Promise.resolve();
        const periodStart = document.getElementById('pay-period-start');
        const periodEnd = document.getElementById('pay-period-end');
        const previewDialog = document.getElementById('receipt-preview');
        const previewStatus = document.getElementById('receipt-preview-status');
        const previewPages = document.getElementById('receipt-preview-pages');
        const printButton = document.getElementById('receipt-print');
        const printFrame = document.getElementById('receipt-print-frame');
        const reopenButton = document.getElementById('receipt-preview-open');
        bindModal(previewDialog);

        printButton.addEventListener('click', () => {
            if (!receiptUrl || !printFrame.contentWindow) return;
            printFrame.contentWindow.focus();
            printFrame.contentWindow.print();
        });

        document.getElementById('receipt-download').addEventListener('click', () => {
            if (!receiptUrl) return;
            const link = document.createElement('a');
            link.href = receiptUrl;
            link.download = receiptName || '收据.pdf';
            document.body.appendChild(link);
            link.click();
            link.remove();
        });

        function loadPdfJs() {
            if (window.pdfjsLib) {
                window.pdfjsLib.GlobalWorkerOptions.workerSrc = '/vendor/pdfjs/pdf.worker.min.js';
                return Promise.resolve();
            }
            if (!pdfJsPromise) {
                pdfJsPromise = new Promise((resolve, reject) => {
                    const script = document.createElement('script');
                    script.src = '/vendor/pdfjs/pdf.min.js';
                    script.onload = () => {
                        window.pdfjsLib.GlobalWorkerOptions.workerSrc = '/vendor/pdfjs/pdf.worker.min.js';
                        resolve();
                    };
                    script.onerror = () => reject(new Error('收据预览组件加载失败'));
                    document.head.appendChild(script);
                });
            }
            return pdfJsPromise;
        }

        async function fetchReceipt(url) {
            const response = await fetch(url, {
                headers: { Authorization: 'Bearer ' + localStorage.getItem('admin_token') },
            });
            if (response.status === 401) {
                localStorage.removeItem('admin_token');
                window.location.replace('/admin/login');
                throw new Error('请重新登录');
            }
            if (!response.ok) {
                const payload = await response.json().catch(() => ({}));
                throw new Error(payload.message || '收据加载失败');
            }
            return response.blob();
        }

        async function renderReceipt(blob) {
            await loadPdfJs();
            const data = new Uint8Array(await blob.arrayBuffer());
            const pdf = await window.pdfjsLib.getDocument({ data }).promise;
            const width = Math.max(document.getElementById('receipt-preview-scroll').clientWidth - 32, 640);
            previewPages.innerHTML = '';
            for (let index = 1; index <= pdf.numPages; index += 1) {
                const page = await pdf.getPage(index);
                const base = page.getViewport({ scale: 1 });
                const pixelRatio = Math.max(window.devicePixelRatio || 1, 1);
                const viewport = page.getViewport({ scale: (width / base.width) * pixelRatio });
                const canvas = document.createElement('canvas');
                canvas.width = Math.floor(viewport.width);
                canvas.height = Math.floor(viewport.height);
                canvas.className = 'fi-receipt-page';
                canvas.style.width = width + 'px';
                canvas.setAttribute('aria-label', '收据第 ' + index + ' 页');
                previewPages.appendChild(canvas);
                await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
            }
            previewStatus.hidden = true;
        }

        function preparePrint(blob) {
            printButton.disabled = true;
            if (receiptUrl) URL.revokeObjectURL(receiptUrl);
            receiptUrl = URL.createObjectURL(blob);
            return new Promise((resolve) => {
                let settled = false;
                const done = () => {
                    if (settled) return;
                    settled = true;
                    printButton.disabled = false;
                    resolve();
                };
                printFrame.onload = () => window.setTimeout(done, 400);
                printFrame.src = receiptUrl;
                window.setTimeout(done, 2000);
            });
        }

        async function openReceipt(url, receiptNo) {
            receiptName = receiptNo + '.pdf';
            document.getElementById('receipt-preview-title').textContent = '收据预览 ' + receiptNo;
            previewStatus.hidden = false;
            previewStatus.textContent = '正在生成预览';
            previewPages.innerHTML = '';
            printButton.disabled = true;
            reopenButton.hidden = false;
            if (!previewDialog.open) previewDialog.showModal();
            const blob = await fetchReceipt(url);
            await Promise.all([preparePrint(blob), renderReceipt(blob)]);
        }

        function currentType() {
            return typeInput.value;
        }

        function pad(value) {
            return String(value).padStart(2, '0');
        }

        function isoDate(date) {
            return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
        }

        function resetPeriod(validUntil) {
            periodTouched = false;
            subjectValidUntil = validUntil || null;
            let start = periodStart.dataset.default || '';
            if (validUntil) {
                const next = new Date(`${validUntil}T00:00:00`);
                next.setDate(next.getDate() + 1);
                start = isoDate(next);
            }
            periodStart.value = start;
            if (start) {
                const [year, month] = start.split('-').map(Number);
                periodEnd.value = isoDate(new Date(year, month, 0));
            } else {
                periodEnd.value = periodEnd.dataset.default || '';
            }
        }

        function showFilters() {
            Object.entries(filters).forEach(([key, element]) => {
                element.hidden = key !== currentType();
            });
            results.innerHTML = '';
            billsBox.innerHTML = '<p class="text-sm text-gray-500">先搜索并选择一个缴费对象。</p>';
            subjectId = null;
            subjectValidUntil = null;
            payable.value = '';
            amount.value = '';
            resetPeriod(null);
        }

        function selectedStandard() {
            const select = document.getElementById('pay-standard');
            return select ? select.value : '';
        }

        function scheduleQuote() {
            quotePromise = updateQuote();
        }

        async function updateQuote() {
            const standardId = selectedStandard();
            const seq = ++quoteSeq;
            if (!subjectId || !standardId || !periodStart.value || !periodEnd.value || periodStart.value > periodEnd.value) {
                if (seq !== quoteSeq) return;
                if (!subjectId || !standardId) {
                    payable.value = '';
                    amount.value = '';
                }
                return;
            }
            const params = new URLSearchParams({
                type: currentType(),
                subject_id: String(subjectId),
                fee_standard_id: standardId,
                period_start: periodStart.value,
                period_end: periodEnd.value,
            });
            const payload = await request('/api/admin/payment-orders/quote?' + params.toString());
            if (seq !== quoteSeq) return;
            payable.value = payload.data.amount;
            amount.value = payload.data.amount;
        }

        function refreshAmount() {
            scheduleQuote();
        }

        async function loadBills(id) {
            subjectId = id;
            const payload = await request('/api/admin/payment-orders/unpaid?type=' + encodeURIComponent(currentType()) + '&subject_id=' + id);
            const data = payload.data;
            const standards = data.standards || [];
            const options = standards.map((item) => `<option value="${esc(item.id)}">${esc(item.name)}</option>`).join('');
            const state = data.overdue ? '待缴费' : '未到期';
            billsBox.innerHTML = `
                <p class="text-sm text-gray-500">当前有效期：${data.valid_until ? esc(data.valid_until) : '未设置'}（${state}）</p>
                <label class="fi-label">收费标准
                    <select class="fi-input" id="pay-standard">${options || '<option value="">暂无收费标准</option>'}</select>
                </label>
            `;
            resetPeriod(data.valid_until);
            const select = document.getElementById('pay-standard');
            if (select) select.addEventListener('change', refreshAmount);
            refreshAmount();
        }

        function resultLabel(type, item) {
            if (type === 'storefront') return [item.door_no, item.shop_name, item.contact_name].filter(Boolean).join(' ');
            if (type === 'vehicle') return [item.code, item.owner_name, item.phone].filter(Boolean).join(' ');
            return [item.room_code, item.building ? item.building.name : '', item.unit, item.room_number, item.owner_name].filter(Boolean).join(' ');
        }

        periodStart.addEventListener('change', () => {
            periodTouched = true;
            scheduleQuote();
        });
        periodEnd.addEventListener('change', () => {
            periodTouched = true;
            scheduleQuote();
        });
        typeInput.addEventListener('change', showFilters);

        document.getElementById('subject-find').addEventListener('click', async () => {
            const type = currentType();
            const params = new URLSearchParams({ per_page: '20' });
            let path = '/api/admin/houses';
            if (type === 'house') {
                params.set('room_code', document.getElementById('pay-room-code').value.trim());
                params.set('owner_name', document.getElementById('pay-owner').value.trim());
            } else if (type === 'storefront') {
                path = '/api/admin/storefronts';
                params.set('door_no', document.getElementById('pay-door').value.trim());
                params.set('shop_name', document.getElementById('pay-shop').value.trim());
                params.set('contact_name', document.getElementById('pay-contact').value.trim());
            } else {
                path = '/api/admin/vehicles';
                params.set('code', document.getElementById('pay-code').value.trim());
                params.set('owner_name', document.getElementById('pay-vehicle-owner').value.trim());
                params.set('phone', document.getElementById('pay-phone').value.trim());
            }
            try {
                const payload = await request(path + '?' + params.toString());
                results.innerHTML = '';
                if (!payload.data.list.length) {
                    results.className = 'text-sm text-gray-500';
                    results.textContent = '没有找到记录';
                    return;
                }
                results.className = 'grid gap-2';
                payload.data.list.forEach((item) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'house-result';
                    button.textContent = resultLabel(type, item);
                    button.addEventListener('click', async () => {
                        results.querySelectorAll('.house-result').forEach((node) => node.classList.remove('active'));
                        button.classList.add('active');
                        try {
                            await loadBills(item.id);
                        } catch (error) {
                            notify(error.message, true);
                        }
                    });
                    results.appendChild(button);
                });
            } catch (error) {
                notify(error.message, true);
            }
        });

        document.getElementById('pay-form').addEventListener('submit', async (event) => {
            event.preventDefault();
            const standardId = selectedStandard();
            if (!subjectId || !standardId) {
                notify('请先选择缴费对象和收费标准', true);
                return;
            }
            if (subjectValidUntil && periodEnd.value <= subjectValidUntil) {
                notify('收费结束必须晚于当前有效期', true);
                return;
            }
            if (!periodStart.value || !periodEnd.value) {
                notify('请选择收费开始和结束时间', true);
                return;
            }
            if (periodStart.value > periodEnd.value) {
                notify('收费结束不能早于收费开始', true);
                return;
            }
            try {
                await quotePromise;
                if (!payable.value || Number(payable.value) <= 0) {
                    notify('请输入应收金额', true);
                    return;
                }
                const payload = await request('/api/admin/payments', {
                    method: 'POST',
                    body: JSON.stringify({
                        type: currentType(),
                        subject_id: subjectId,
                        fee_standard_id: Number(standardId),
                        amount: Number(amount.value),
                        payable_amount: Number(payable.value),
                        payment_method: document.getElementById('pay-method').value,
                        remark: document.getElementById('pay-remark').value.trim() || null,
                        period_start: periodStart.value,
                        period_end: periodEnd.value,
                    }),
                });
                notify('缴费成功，收据编号 ' + payload.data.receipt_no);
                reopenButton.onclick = () => {
                    openReceipt(payload.data.receipt_url, payload.data.receipt_no).catch((error) => notify(error.message, true));
                };
                await openReceipt(payload.data.receipt_url, payload.data.receipt_no);
                await loadBills(subjectId);
            } catch (error) {
                notify(error.message, true);
            }
        });
    }

    async function arrears() {
        await fillBuildingOptions();
        const table = document.querySelector('#arrears-table tbody');
        let page = 1;

        function params(nextPage) {
            return new URLSearchParams({
                page: String(nextPage || page),
                per_page: '10',
                building_id: document.getElementById('arrears-building').value,
                type: document.getElementById('arrears-type').value,
                unpaid_only: document.getElementById('arrears-unpaid').checked ? '1' : '0',
            });
        }

        async function load(nextPage) {
            page = nextPage || page;
            const payload = await request('/api/admin/bills/arrears?' + params(page).toString());
            table.innerHTML = payload.data.list.map((item) => `
                <tr>
                    <td>${esc(item.subject_label)}</td>
                    <td>${esc(item.owner_name || '—')}</td>
                    <td>${esc(item.fee_name)}</td>
                    <td>${esc(item.amount)}</td>
                    <td>${textOrDash(item.valid_until)}</td>
                    <td>${esc(item.overdue_days)}</td>
                </tr>
            `).join('') || emptyRow(6, '没有符合条件的记录');
            pager(document.getElementById('arrears-pager'), payload.data.pagination, load);
        }

        document.getElementById('arrears-search').addEventListener('click', () => load(1).catch((error) => notify(error.message, true)));
        document.getElementById('arrears-export').addEventListener('click', async () => {
            try {
                await download('/api/admin/bills/arrears/export?' + params(page).toString(), '欠费查询.xlsx');
            } catch (error) {
                notify(error.message, true);
            }
        });
        await load(1);
    }

    function vehiclePayload(form) {
        const body = formData(form);
        ['owner_name', 'valid_until', 'phone', 'remark'].forEach((key) => {
            if (body[key] === '') body[key] = null;
        });
        const id = body.id || '';
        delete body.id;
        return { body, id };
    }

    async function saveVehicle(form) {
        const { body, id } = vehiclePayload(form);
        await request('/api/admin/vehicles' + (id ? '/' + id : ''), {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(body),
        });
        return id;
    }

    async function vehicles() {
        const table = document.querySelector('#vehicle-table tbody');
        const pagerBox = document.getElementById('vehicle-pager');
        const form = document.getElementById('vehicle-form');
        const dialog = document.getElementById('vehicle-modal');
        let page = 1;
        bindModal(dialog);

        async function load(nextPage) {
            page = nextPage || page;
            const params = new URLSearchParams({
                per_page: '15',
                page: String(page),
                code: document.getElementById('vehicle-code-filter').value.trim(),
                owner_name: document.getElementById('vehicle-owner-filter').value.trim(),
                phone: document.getElementById('vehicle-phone-filter').value.trim(),
            });
            const payload = await request('/api/admin/vehicles?' + params.toString());
            table.innerHTML = payload.data.list.map((item) => `
                <tr>
                    <td>${esc(item.code)}</td>
                    <td>${textOrDash(item.owner_name)}</td>
                    <td>${textOrDash(item.valid_until)}</td>
                    <td>${textOrDash(item.phone)}</td>
                    <td>${textOrDash(item.remark)}</td>
                    <td>${actions('data-edit-vehicle', item.id, 'data-delete-vehicle', item.id, 'vehicles')}</td>
                </tr>
            `).join('') || emptyRow(6, '还没有车辆');
            table.querySelectorAll('[data-edit-vehicle]').forEach((button) => {
                button.addEventListener('click', () => {
                    const item = payload.data.list.find((row) => String(row.id) === button.dataset.editVehicle);
                    form.id.value = item.id;
                    form.code.value = item.code;
                    form.owner_name.value = item.owner_name || '';
                    form.valid_until.value = item.valid_until || '';
                    form.phone.value = item.phone || '';
                    form.remark.value = item.remark || '';
                    dialog.showModal();
                });
            });
            table.querySelectorAll('[data-delete-vehicle]').forEach((button) => {
                button.addEventListener('click', async () => {
                    if (!window.confirm('删除这辆车？')) return;
                    try {
                        await request('/api/admin/vehicles/' + button.dataset.deleteVehicle, { method: 'DELETE' });
                        notify('车辆已删除');
                        await load(page);
                    } catch (error) {
                        notify(error.message, true);
                    }
                });
            });
            pager(pagerBox, payload.data.pagination, load);
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                await saveVehicle(form);
                dialog.close();
                notify('车辆已更新');
                await load(page);
            } catch (error) {
                notify(error.message, true);
            }
        });

        document.getElementById('vehicle-search').addEventListener('click', () => load(1));
        document.getElementById('vehicle-template').addEventListener('click', async () => {
            try {
                await download('/api/admin/vehicles/import-template', '车辆信息导入模板.xlsx');
            } catch (error) {
                notify(error.message, true);
            }
        });
        document.getElementById('vehicle-import').addEventListener('change', async (event) => {
            const file = event.target.files && event.target.files[0];
            event.target.value = '';
            if (!file) return;
            const body = new FormData();
            body.append('file', file);
            try {
                const response = await fetch('/api/admin/vehicles/import', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        Authorization: 'Bearer ' + localStorage.getItem('admin_token'),
                    },
                    body,
                });
                if (response.status === 401) {
                    localStorage.removeItem('admin_token');
                    window.location.replace('/admin/login');
                    return;
                }
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(payload.message || '导入失败');
                const data = payload.data || {};
                const summary = `导入完成：新增 ${data.created || 0}，更新 ${data.updated || 0}，失败 ${data.failed || 0}`;
                const details = (data.errors || []).slice(0, 3).map((item) => `第 ${item.row} 行${item.message}`).join('；');
                notify(details ? summary + '。' + details : summary, (data.failed || 0) > 0 && !(data.created || data.updated));
                await load(1);
            } catch (error) {
                notify(error.message, true);
            }
        });
        await load(1);
    }

    function storefrontPayload(form) {
        const body = formData(form);
        ['serial_no', 'shop_name', 'area', 'contact_name', 'phone', 'paid_until', 'remark'].forEach((key) => {
            if (body[key] === '') body[key] = null;
        });
        if (body.serial_no !== null) body.serial_no = Number(body.serial_no);
        if (body.area !== null) body.area = Number(body.area);
        const id = body.id || '';
        delete body.id;
        return { body, id };
    }

    async function saveStorefront(form) {
        const { body, id } = storefrontPayload(form);
        await request('/api/admin/storefronts' + (id ? '/' + id : ''), {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(body),
        });
        return id;
    }

    async function storefronts() {
        const table = document.querySelector('#storefront-table tbody');
        const pagerBox = document.getElementById('storefront-pager');
        const form = document.getElementById('storefront-form');
        const dialog = document.getElementById('storefront-modal');
        let page = 1;
        bindModal(dialog);

        async function load(nextPage) {
            page = nextPage || page;
            const params = new URLSearchParams({
                per_page: '15',
                page: String(page),
                door_no: document.getElementById('storefront-door-filter').value.trim(),
                shop_name: document.getElementById('storefront-shop-filter').value.trim(),
                contact_name: document.getElementById('storefront-contact-filter').value.trim(),
                phone: document.getElementById('storefront-phone-filter').value.trim(),
            });
            const payload = await request('/api/admin/storefronts?' + params.toString());
            table.innerHTML = payload.data.list.map((item) => `
                <tr>
                    <td>${textOrDash(item.serial_no)}</td>
                    <td>${esc(item.door_no)}</td>
                    <td>${textOrDash(item.shop_name)}</td>
                    <td>${textOrDash(item.area)}</td>
                    <td>${textOrDash(item.contact_name)}</td>
                    <td>${textOrDash(item.phone)}</td>
                    <td>${textOrDash(item.paid_until)}</td>
                    <td>${textOrDash(item.remark)}</td>
                    <td>${actions('data-edit-storefront', item.id, 'data-delete-storefront', item.id, 'storefronts')}</td>
                </tr>
            `).join('') || emptyRow(9, '还没有门面房');
            table.querySelectorAll('[data-edit-storefront]').forEach((button) => {
                button.addEventListener('click', () => {
                    const item = payload.data.list.find((row) => String(row.id) === button.dataset.editStorefront);
                    form.id.value = item.id;
                    form.serial_no.value = item.serial_no || '';
                    form.door_no.value = item.door_no;
                    form.shop_name.value = item.shop_name || '';
                    form.area.value = item.area || '';
                    form.contact_name.value = item.contact_name || '';
                    form.phone.value = item.phone || '';
                    form.paid_until.value = item.paid_until || '';
                    form.remark.value = item.remark || '';
                    dialog.showModal();
                });
            });
            table.querySelectorAll('[data-delete-storefront]').forEach((button) => {
                button.addEventListener('click', async () => {
                    if (!window.confirm('删除这间门面房？')) return;
                    try {
                        await request('/api/admin/storefronts/' + button.dataset.deleteStorefront, { method: 'DELETE' });
                        notify('门面房已删除');
                        await load(page);
                    } catch (error) {
                        notify(error.message, true);
                    }
                });
            });
            pager(pagerBox, payload.data.pagination, load);
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                await saveStorefront(form);
                dialog.close();
                notify('门面房已更新');
                await load(page);
            } catch (error) {
                notify(error.message, true);
            }
        });

        document.getElementById('storefront-search').addEventListener('click', () => load(1));
        document.getElementById('storefront-template').addEventListener('click', async () => {
            try {
                await download('/api/admin/storefronts/import-template', '门面房导入模板.xlsx');
            } catch (error) {
                notify(error.message, true);
            }
        });
        document.getElementById('storefront-import').addEventListener('change', async (event) => {
            const file = event.target.files && event.target.files[0];
            event.target.value = '';
            if (!file) return;
            const body = new FormData();
            body.append('file', file);
            try {
                const response = await fetch('/api/admin/storefronts/import', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        Authorization: 'Bearer ' + localStorage.getItem('admin_token'),
                    },
                    body,
                });
                if (response.status === 401) {
                    localStorage.removeItem('admin_token');
                    window.location.replace('/admin/login');
                    return;
                }
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(payload.message || '导入失败');
                const data = payload.data || {};
                const summary = `导入完成：新增 ${data.created || 0}，更新 ${data.updated || 0}，失败 ${data.failed || 0}`;
                const details = (data.errors || []).slice(0, 3).map((item) => `第 ${item.row} 行${item.message}`).join('；');
                notify(details ? summary + '。' + details : summary, (data.failed || 0) > 0 && !(data.created || data.updated));
                await load(1);
            } catch (error) {
                notify(error.message, true);
            }
        });
        await load(1);
    }

    async function storefrontCreate() {
        const form = document.getElementById('storefront-form');
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                await saveStorefront(form);
                notify('门面房已新增');
                window.location.assign('/admin/storefronts');
            } catch (error) {
                notify(error.message, true);
            }
        });
    }

    async function vehicleCreate() {
        const form = document.getElementById('vehicle-form');
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                await saveVehicle(form);
                notify('车辆已新增');
                window.location.assign('/admin/vehicles');
            } catch (error) {
                notify(error.message, true);
            }
        });
    }

    async function accounts() {
        const table = document.querySelector('#account-table tbody');
        const pagerBox = document.getElementById('account-pager');
        const form = document.getElementById('account-form');
        const dialog = document.getElementById('account-modal');
        const passwordDialog = document.getElementById('password-modal');
        const passwordForm = document.getElementById('password-form');
        let page = 1;
        let roles = [];
        bindModal(dialog);
        bindModal(passwordDialog);

        roles = await fetchAll('/api/admin/roles');
        form.role_id.innerHTML = roles.map((role) => `<option value="${role.id}">${esc(role.name)}${Number(role.status) === 1 ? '' : '（停用）'}</option>`).join('');

        function openAccount(item) {
            form.id.value = item ? item.id : '';
            form.name.value = item ? item.name : '';
            form.username.value = item ? item.username : '';
            form.username.readOnly = !!item;
            form.password.value = '';
            form.password.required = !item;
            document.getElementById('account-password-field').classList.toggle('hidden', !!item);
            form.role_id.value = item && item.role ? item.role.id : (roles[0] ? roles[0].id : '');
            form.status.value = item ? item.status : 1;
            document.getElementById('account-modal-title').textContent = item ? '编辑账户' : '新增账户';
            dialog.showModal();
        }

        async function load(nextPage) {
            page = nextPage || page;
            const keyword = document.getElementById('account-keyword').value.trim();
            const payload = await request('/api/admin/accounts?per_page=15&page=' + page + '&keyword=' + encodeURIComponent(keyword));
            table.innerHTML = payload.data.list.map((item) => `
                <tr>
                    <td>${esc(item.name)}</td>
                    <td>${esc(item.username)}</td>
                    <td>${item.is_super ? '超级管理员' : esc(item.role ? item.role.name : '未分配')}</td>
                    <td>${statusText(item.status)}</td>
                    <td>${esc(item.last_login_at || '—')}</td>
                    <td>
                        <div class="flex justify-end gap-2">
                            ${item.is_super ? '' : `<button type="button" class="fi-btn fi-btn-gray" data-edit-account="${item.id}">编辑</button>`}
                            <button type="button" class="fi-btn fi-btn-gray" data-password-account="${item.id}">重置密码</button>
                            ${item.is_super ? '' : `<button type="button" class="fi-btn fi-btn-danger" data-delete-account="${item.id}">删除</button>`}
                        </div>
                    </td>
                </tr>
            `).join('') || emptyRow(6, roles.length ? '还没有其他账户' : '请先新增角色');
            table.querySelectorAll('[data-edit-account]').forEach((button) => {
                button.addEventListener('click', () => {
                    openAccount(payload.data.list.find((row) => String(row.id) === button.dataset.editAccount));
                });
            });
            table.querySelectorAll('[data-password-account]').forEach((button) => {
                button.addEventListener('click', () => {
                    const item = payload.data.list.find((row) => String(row.id) === button.dataset.passwordAccount);
                    passwordForm.id.value = item.id;
                    passwordForm.password.value = '';
                    document.getElementById('password-account').textContent = item.name + '（' + item.username + '）';
                    passwordDialog.showModal();
                });
            });
            table.querySelectorAll('[data-delete-account]').forEach((button) => {
                button.addEventListener('click', async () => {
                    if (!window.confirm('删除这个账户？')) return;
                    try {
                        await request('/api/admin/accounts/' + button.dataset.deleteAccount, { method: 'DELETE' });
                        notify('账户已删除');
                        await load(page);
                    } catch (error) {
                        notify(error.message, true);
                    }
                });
            });
            pager(pagerBox, payload.data.pagination, load);
        }

        document.getElementById('account-create').addEventListener('click', () => {
            if (!roles.length) {
                notify('请先新增角色', true);
                return;
            }
            openAccount(null);
        });
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const body = formData(form);
            const id = body.id || '';
            body.role_id = Number(body.role_id);
            body.status = Number(body.status);
            delete body.id;
            if (id) delete body.password;
            try {
                await request('/api/admin/accounts' + (id ? '/' + id : ''), {
                    method: id ? 'PUT' : 'POST',
                    body: JSON.stringify(body),
                });
                dialog.close();
                notify(id ? '账户已更新' : '账户已新增');
                await load(1);
            } catch (error) {
                notify(error.message, true);
            }
        });
        passwordForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                await request('/api/admin/accounts/' + passwordForm.id.value + '/password', {
                    method: 'PATCH',
                    body: JSON.stringify({ password: passwordForm.password.value }),
                });
                passwordDialog.close();
                notify('密码已重置');
            } catch (error) {
                notify(error.message, true);
            }
        });
        document.getElementById('account-search').addEventListener('click', () => load(1).catch((error) => notify(error.message, true)));
        await load(1);
    }

    async function roles() {
        const table = document.querySelector('#role-table tbody');
        const pagerBox = document.getElementById('role-pager');
        const form = document.getElementById('role-form');
        const dialog = document.getElementById('role-modal');
        const permissionBox = document.getElementById('role-permissions');
        let page = 1;
        bindModal(dialog);

        const catalog = await request('/api/admin/permissions');
        permissionBox.innerHTML = (catalog.data || []).map((group) => `
            <section>
                <h3 class="text-sm font-semibold text-gray-950">${esc(group.label)}</h3>
                <div class="mt-2 flex flex-wrap gap-4">
                    ${group.items.map((item) => `<label class="fi-check"><input type="checkbox" value="${esc(item.key)}"> ${esc(item.label)}</label>`).join('')}
                </div>
            </section>
        `).join('');

        function openRole(item) {
            form.id.value = item ? item.id : '';
            form.name.value = item ? item.name : '';
            form.remark.value = item ? (item.remark || '') : '';
            form.status.value = item ? item.status : 1;
            const selected = new Set(item ? item.permissions : []);
            permissionBox.querySelectorAll('input').forEach((input) => {
                input.checked = selected.has(input.value);
            });
            document.getElementById('role-modal-title').textContent = item ? '编辑角色' : '新增角色';
            dialog.showModal();
        }

        async function load(nextPage) {
            page = nextPage || page;
            const keyword = document.getElementById('role-keyword').value.trim();
            const payload = await request('/api/admin/roles?per_page=15&page=' + page + '&keyword=' + encodeURIComponent(keyword));
            table.innerHTML = payload.data.list.map((item) => `
                <tr>
                    <td>${esc(item.name)}</td>
                    <td>${item.permissions.length} 项</td>
                    <td>${esc(item.account_count)}</td>
                    <td>${statusText(item.status)}</td>
                    <td>
                        <div class="flex justify-end gap-2">
                            <button type="button" class="fi-btn fi-btn-gray" data-edit-role="${item.id}">编辑</button>
                            <button type="button" class="fi-btn fi-btn-danger" data-delete-role="${item.id}">删除</button>
                        </div>
                    </td>
                </tr>
            `).join('') || emptyRow(5, '还没有角色');
            table.querySelectorAll('[data-edit-role]').forEach((button) => {
                button.addEventListener('click', () => {
                    openRole(payload.data.list.find((row) => String(row.id) === button.dataset.editRole));
                });
            });
            table.querySelectorAll('[data-delete-role]').forEach((button) => {
                button.addEventListener('click', async () => {
                    if (!window.confirm('删除这个角色？')) return;
                    try {
                        await request('/api/admin/roles/' + button.dataset.deleteRole, { method: 'DELETE' });
                        notify('角色已删除');
                        await load(page);
                    } catch (error) {
                        notify(error.message, true);
                    }
                });
            });
            pager(pagerBox, payload.data.pagination, load);
        }

        document.getElementById('role-create').addEventListener('click', () => openRole(null));
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const body = formData(form);
            const id = body.id || '';
            body.status = Number(body.status);
            body.permissions = [...permissionBox.querySelectorAll('input:checked')].map((input) => input.value);
            if (body.remark === '') body.remark = null;
            delete body.id;
            try {
                await request('/api/admin/roles' + (id ? '/' + id : ''), {
                    method: id ? 'PUT' : 'POST',
                    body: JSON.stringify(body),
                });
                dialog.close();
                notify(id ? '角色已更新' : '角色已新增');
                await load(1);
            } catch (error) {
                notify(error.message, true);
            }
        });
        document.getElementById('role-search').addEventListener('click', () => load(1).catch((error) => notify(error.message, true)));
        await load(1);
    }

    async function operationLogs() {
        const table = document.querySelector('#log-table tbody');
        const pagerBox = document.getElementById('log-pager');
        let page = 1;

        async function load(nextPage) {
            page = nextPage || page;
            const params = new URLSearchParams({
                page: String(page),
                per_page: '15',
                keyword: document.getElementById('log-keyword').value.trim(),
                module: document.getElementById('log-module').value,
                action: document.getElementById('log-action').value,
                date_from: document.getElementById('log-from').value,
                date_to: document.getElementById('log-to').value,
            });
            const payload = await request('/api/admin/operation-logs?' + params.toString());
            table.innerHTML = payload.data.list.map((item) => `
                <tr>
                    <td>${esc(item.created_at || '—')}</td>
                    <td>${esc(item.admin_name)}<span class="block text-xs text-gray-500">${esc(item.username)}</span></td>
                    <td>${esc(item.module_label)}</td>
                    <td>${esc(item.action_label)}</td>
                    <td>${esc(item.summary)}</td>
                    <td>${esc(item.ip || '—')}</td>
                </tr>
            `).join('') || emptyRow(6, '还没有操作记录');
            pager(pagerBox, payload.data.pagination, load);
        }

        document.getElementById('log-search').addEventListener('click', () => load(1).catch((error) => notify(error.message, true)));
        await load(1);
    }

    window.AdminPages = { buildings, buildingCreate, houses, houseCreate, vehicles, vehicleCreate, storefronts, storefrontCreate, fees, feeCreate, paymentOrders, payments, arrears, accounts, roles, operationLogs };
})();
