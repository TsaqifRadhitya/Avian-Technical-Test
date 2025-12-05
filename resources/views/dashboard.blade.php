<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}"> {{-- Diperlukan untuk AJAX POST --}}
    <title>Real-Time Inventory Dashboard</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"
        integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
</head>

<body class="bg-gray-50 p-8">
    <h1 class="text-3xl font-extrabold text-gray-900 mb-8 border-b pb-2">Inventory Spare Part Dashboard</h1>
    <div id="toast-container" class="fixed top-5 right-5 z-50 space-y-2">
    </div>
    <div class="mb-6 flex justify-between items-center">
        <button id="openCreateModal"
            class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded shadow-lg transition duration-150 ease-in-out">
            Record Spare Part Usage
        </button>
        <span id="last-updated-time" class="text-sm text-gray-500"></span>
    </div>
    <div class="bg-white p-6 rounded-lg shadow-md mb-6 flex space-x-4 items-end">
        <div class="flex-1">
            <label for="search-input" class="block text-sm font-medium text-gray-700">Search Part (Code/Name)</label>
            <input type="text" id="search-input" placeholder="e.g., BP-001 or Seal Kit"
                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2 focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div class="flex-1">
            <label for="filter-category" class="block text-sm font-medium text-gray-700">Filter by Category</label>
            <select id="filter-category" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                <option value="">All Categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}">{{ $category }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex-1">
            <label for="filter-status" class="block text-sm font-medium text-gray-700">Filter by Status</label>
            <select id="filter-status" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2">
                <option value="">All Statuses</option>
                <option value="safe">Safe (Aman)</option>
                <option value="critical">Critical (Kritis)</option>
            </select>
        </div>
    </div>
    <div class="bg-white shadow-xl rounded-lg overflow-hidden">
        <div id="loading-indicator" class="text-center p-4 text-blue-600 hidden">
            <svg class="animate-spin inline-block w-5 h-5 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                </circle>
                <path class="opacity-75" fill="currentColor"
                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                </path>
            </svg>
            Loading Data...
        </div>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-100">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Part Code
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Part Name
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Current
                        Stock</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Minimum
                        Stock</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status
                    </th>
                </tr>
            </thead>
            <tbody id="inventory-table-body" class="bg-white divide-y divide-gray-200">
                <tr>
                    <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">Awaiting data...</td>
                </tr>
            </tbody>
        </table>
    </div>
    <dialog id="create-usage-modal" class="p-10 rounded-2xl overflow-hidden">
        <form id="form-create-usage" class="flex flex-col gap-4 w-96">
            <h2 class="text-2xl font-bold border-b pb-2">Record Spare Part Usage</h2>
            <div id="validation-errors" class="hidden p-3 bg-red-100 text-red-700 rounded text-sm"></div>
            <label for="modal-machine-id" class="font-medium">Machine:</label>
            <select required name="machine_id" id="modal-machine-id" class="w-full">
                @foreach ($machines as $machine)
                    <option value="{{ $machine->id }}">{{ $machine->machine_name }}</option>
                @endforeach
            </select>
            <label for="modal-spare-part-id" class="font-medium">Spare Part:</label>
            <select required name="spare_part_id" id="modal-spare-part-id" class="w-full">
                @foreach ($spare_parts as $spare_part)
                    <option value="{{ $spare_part->id }}" data-stock="{{ $spare_part->current_stock }}">
                        {{ $spare_part->part_name }} (Stock: {{ $spare_part->current_stock }})
                    </option>
                @endforeach
            </select>
            <label for="modal-quantity" class="font-medium">Quantity Used:</label>
            <input type="number" name="quantity_used" id="modal-quantity" required min="1"
                placeholder="Enter quantity"
                class="p-2 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500">
            <div id="quantity-error" class="text-sm text-red-500 hidden"></div>
            <label for="modal-notes" class="font-medium">Notes:</label>
            <textarea name="notes" id="modal-notes" rows="3" placeholder="Notes on usage or repair..."
                class="p-2 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500"></textarea>
            <label for="modal-recorded-by" class="font-medium">Recorded By:</label>
            <input type="text" name="recorded_by" id="modal-recorded-by" required placeholder="Technician name"
                class="p-2 border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500">
            <div class="flex flex-col justify-end gap-2 mt-4">
                <button id="submit-usage-btn" type="submit"
                    class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded shadow disabled:opacity-50">
                    💾 Save Record
                </button>
                <button type="button" id="close-modal-btn"
                    class="bg-gray-400 hover:bg-gray-500 text-white font-bold py-2 px-4 rounded">
                    Cancel
                </button>
            </div>
        </form>
    </dialog>
    <script>
        $(document).ready(function() {
            const API_URL_INVENTORY = '/api/dashboard/data';
            const API_URL_RECORD_USAGE = '/api/spare-parts/usege/record';
            const $tableBody = $('#inventory-table-body');
            const $loadingIndicator = $('#loading-indicator');
            const $search = $('#search-input');
            const $categoryFilter = $('#filter-category');
            const $statusFilter = $('#filter-status');
            const $modal = $('#create-usage-modal');
            const $form = $('#form-create-usage');
            const $submitBtn = $('#submit-usage-btn');
            const $validationErrors = $('#validation-errors');
            let filterState = {
                search: '',
                category: '',
                status: ''
            };
            const debounce = (func, delay) => {
                let timeoutId;
                return function(...args) {
                    clearTimeout(timeoutId);
                    timeoutId = setTimeout(() => func.apply(this, args), delay);
                };
            };
            const showToast = (message, type = 'success') => {
                const bgClass = type === 'success' ? 'bg-green-500' :
                    type === 'error' ? 'bg-red-500' : 'bg-blue-500';
                const toastHtml = `
            <div class="p-4 text-white ${bgClass} rounded-lg shadow-xl flex items-center transition-opacity duration-300" role="alert">
                <p>${message}</p>
            </div>
        `;
                const $toast = $(toastHtml).hide().fadeIn(300);
                $('#toast-container').append($toast);
                setTimeout(() => $toast.fadeOut(500, function() {
                    $(this).remove();
                }), 5000);
            };
            const renderTable = (data) => {
                $tableBody.empty();
                if (data.length === 0) {
                    $tableBody.html(
                        '<tr><td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No spare parts found matching the criteria.</td></tr>'
                    );
                    return;
                }
                data.forEach(item => {
                    const isCritical = item.current_stock < item.minimum_stock;
                    const statusText = isCritical ? 'Critical' : 'Safe';
                    const statusClass = isCritical ? 'bg-red-500' : 'bg-green-500';
                    const rowClass = isCritical ? 'bg-red-50 hover:bg-red-100' : 'hover:bg-gray-50';
                    const row = `
                <tr class="${rowClass}" data-part-id="${item.id}">
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${item.part_code}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.part_name}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.current_stock}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.minimum_stock}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.category}</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full text-white ${statusClass}">
                            ${statusText}
                        </span>
                    </td>
                </tr>
            `;
                    $tableBody.append(row);
                });
            };
            const fetchInventoryData = () => {
                $loadingIndicator.show();
                const params = {
                    search: filterState.search,
                    category: filterState.category,
                    status: filterState.status
                };

                $.ajax({
                    url: API_URL_INVENTORY,
                    type: 'GET',
                    data: params,
                    dataType: 'json',
                    success: function(response) {
                        renderTable(response.data);
                        $('#last-updated-time').text(
                            `Last updated: ${new Date().toLocaleTimeString()}`);
                    },
                    error: function(xhr) {
                        console.error("Error fetching inventory data:", xhr);
                        const msg =
                            `Failed to fetch data. Status: ${xhr.status}. Retrying in 5 seconds...`;
                        $tableBody.html(
                            `<tr><td colspan="6" class="px-6 py-4 text-center text-red-600 font-medium">${msg}</td></tr>`
                        );
                        showToast(msg, 'error');
                        setTimeout(fetchInventoryData, 5000);
                    },
                    complete: function() {
                        $loadingIndicator.hide();
                    }
                });
            };
            const handleFilterChange = function() {
                filterState.category = $categoryFilter.val();
                filterState.status = $statusFilter.val();
                fetchInventoryData();
            };
            $categoryFilter.on('change', handleFilterChange);
            $statusFilter.on('change', handleFilterChange);
            const debouncedSearch = debounce(function() {
                filterState.search = $search.val();
                fetchInventoryData();
            }, 500);
            $search.on('keyup', debouncedSearch);
            $('#modal-machine-id, #modal-spare-part-id').select2({
                dropdownParent: $modal,
                width: '100%'
            });
            $('#openCreateModal').on('click', () => $modal.get(0).showModal());
            $('#close-modal-btn').on('click', () => $modal.get(0).close());
            $('#modal-quantity').on('input', function() {
                const quantity = parseInt($(this).val());
                const $partSelect = $('#modal-spare-part-id');
                const selectedOption = $partSelect.find('option:selected');
                const currentStock = parseInt(selectedOption.data('stock'));
                const $errorDiv = $('#quantity-error');
                $errorDiv.hide().text('');
                if (quantity <= 0 || isNaN(quantity)) {
                    $errorDiv.text('Quantity must be a number greater than 0.').show();
                    return;
                }
                if (quantity > currentStock) {
                    $errorDiv.text(`Not enough stock. Current stock is ${currentStock}.`).show();
                }
            });
            $form.on('submit', function(e) {
                e.preventDefault();
                $validationErrors.hide().empty();
                const quantity = parseInt($('#modal-quantity').val());
                const recordedBy = $('#modal-recorded-by').val();
                const $partSelect = $('#modal-spare-part-id');
                const currentStock = parseInt($partSelect.find('option:selected').data('stock'));
                if (quantity <= 0 || isNaN(quantity) || !recordedBy || quantity > currentStock) {
                    let errorMsg = 'Please check the form: ';
                    if (quantity <= 0 || isNaN(quantity)) errorMsg += 'Quantity must be > 0. ';
                    if (quantity > currentStock) errorMsg += 'Quantity exceeds current stock. ';
                    if (!recordedBy) errorMsg += 'Recorded By is required.';
                    $validationErrors.html(`<p>${errorMsg}</p>`).show();
                    showToast("Validation failed. Check form errors.", 'error');
                    return;
                }
                $submitBtn.prop('disabled', true).text('Saving...');
                $.ajax({
                    url: API_URL_RECORD_USAGE,
                    type: 'POST',
                    data: $form.serialize(),
                    success: function(response) {
                        showToast("Spare part usage successfully recorded!", 'success');
                        $form.trigger('reset');
                        $('#modal-machine-id, #modal-spare-part-id').val(null).trigger(
                            'change');
                        $modal.get(0).close();
                        fetchInventoryData();
                    },
                    error: function(xhr) {
                        console.error("Record usage failed:", xhr);
                        let errorMessage = 'Failed to record usage. Please try again.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        } else if (xhr.responseText) {
                            errorMessage = `Error: ${xhr.status}. Check console.`;
                        }
                        $validationErrors.html(`<p>Server Error: ${errorMessage}</p>`).show();
                        showToast(errorMessage, 'error');
                    },
                    complete: function() {
                        $submitBtn.prop('disabled', false).text('💾 Save Record');
                    }
                });
            });
            const autoRefresh = () => {
                const currentData = $tableBody.find('tr').map(function() {
                    return $(this).data('part-id');
                }).get();
                $.ajax({
                    url: API_URL_INVENTORY,
                    type: 'GET',
                    data: filterState,
                    dataType: 'json',
                    success: function(response) {
                        const isUserInteracting = $search.is(':focus') || $categoryFilter.is(
                            ':focus') || $statusFilter.is(':focus');
                        if (!isUserInteracting) {
                            fetchInventoryData();
                            showToast("Inventory data refreshed automatically.", 'info');
                        } else {
                            $('#last-updated-time').text(
                                `Last updated: ${new Date().toLocaleTimeString()} (Awaiting filter stability)`
                            );
                        }
                    }
                });
            };
            setInterval(autoRefresh, 15000);
            fetchInventoryData();
        });
    </script>
</body>

</html>
