<x-app-layout title="Pagos">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Pagos') }}
        </h2>
    </x-slot>

    <div class="py-6" x-data="pagosRecibo()" x-init="init && init()">
        <div class="max-w-7xl mx-auto sm:px-4 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                <!-- Columna Izquierda: Formulario y Recibo -->
                <div class="lg:col-span-4">
                    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6 text-gray-900 dark:text-gray-100">
                            <template x-if="readOnlyMode">
                                <div class="mb-3 px-3 py-2 rounded bg-amber-500/20 text-amber-900 border border-amber-400 text-sm not-print">
                                    Vista en modo solo lectura: los campos están deshabilitados.
                                </div>
                            </template>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 not-print">
    <div class="md:col-span-2 bg-gray-50 dark:bg-gray-700 rounded-xl p-5 shadow-inner">
        <h3 class="text-sm font-bold uppercase tracking-wider text-gray-400 dark:text-gray-300 mb-4"> Buscar cliente</h3>
        <div class="grid grid-cols-2 gap-4">
            <div class="col-span-2">
                <label for="numero" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">ID del cliente</label>
                <input id="numero" type="number" placeholder="Ingresa el ID..."
                    class="form-input w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm text-base focus:border-indigo-400 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                    x-model.trim="form.numero" :disabled="readOnlyMode"
                    @focus="form.numero && $event.target.select()"
                    @change="!readOnlyMode && buscar()" @keydown.enter.prevent="!readOnlyMode && buscar()">
                <p class="text-xs text-red-500 mt-1" x-text="error" x-show="error"></p>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Recargo</label>
                <select class="form-select w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm focus:border-indigo-400 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                    x-model="form.recargo" :disabled="readOnlyMode || loadingClient" @change="inputChanged(true)">
                    <option value="no">No</option>
                    <option value="si">Sí</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Pago anterior</label>
                <input type="number" step="1" placeholder="0.00"
                    class="form-input w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm focus:border-indigo-400 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                    x-model.number="form.pago_anterior" :disabled="readOnlyMode" @input="inputChanged(true)">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Método de pago</label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border px-2 py-2 text-xs font-semibold transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-300 disabled:cursor-not-allowed disabled:opacity-50"
                        :class="form.metodo === 'Tarjeta de Crédito'
                            ? 'bg-indigo-600 text-white border-indigo-600 shadow'
                            : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 border-gray-300 dark:border-gray-600 hover:border-indigo-400'"
                        :disabled="readOnlyMode"
                        @click="form.metodo = 'Tarjeta de Crédito'; inputChanged(true)">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                            <path d="M2 10h20"></path>
                        </svg>
                        <span>Tarjeta</span>
                    </button>
                    <button type="button"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border px-2 py-2 text-xs font-semibold transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-300 disabled:cursor-not-allowed disabled:opacity-50"
                        :class="form.metodo === 'Cheque'
                            ? 'bg-indigo-600 text-white border-indigo-600 shadow'
                            : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 border-gray-300 dark:border-gray-600 hover:border-indigo-400'"
                        :disabled="readOnlyMode"
                        @click="form.metodo = 'Cheque'; inputChanged(true)">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="6" width="18" height="12" rx="2"></rect>
                            <path d="M7 12h10"></path>
                        </svg>
                        <span>Cheque</span>
                    </button>
                    <button type="button"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border px-2 py-2 text-xs font-semibold transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-300 disabled:cursor-not-allowed disabled:opacity-50"
                        :class="form.metodo === 'Deposito a cuenta'
                            ? 'bg-indigo-600 text-white border-indigo-600 shadow'
                            : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 border-gray-300 dark:border-gray-600 hover:border-indigo-400'"
                        :disabled="readOnlyMode"
                        @click="form.metodo = 'Deposito a cuenta'; inputChanged(true)">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="9" rx="2"></rect>
                            <path d="M7 15h10"></path>
                            <path d="M12 3v6"></path>
                            <path d="M9 6l3-3 3 3"></path>
                        </svg>
                        <span>Depósito</span>
                    </button>
                    <button type="button"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border px-2 py-2 text-xs font-semibold transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-300 disabled:cursor-not-allowed disabled:opacity-50"
                        :class="form.metodo === 'Efectivo'
                            ? 'bg-indigo-600 text-white border-indigo-600 shadow'
                            : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 border-gray-300 dark:border-gray-600 hover:border-indigo-400'"
                        :disabled="readOnlyMode"
                        @click="form.metodo = 'Efectivo'; inputChanged(true)">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                            <circle cx="12" cy="12" r="2.5"></circle>
                        </svg>
                        <span>Efectivo</span>
                    </button>
                </div>
            </div>

            <div class="col-span-2 grid grid-cols-3 gap-3">
                <div x-show="form.otro!=='cancelacion'">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Pago por adelantado</label>
                    <select class="form-select w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm"
                        x-model="form.prepay" :disabled="readOnlyMode" @change="onPrepayChange()">
                        <option value="no">No</option>
                        <option value="si">Sí</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Otro</label>
                    <select class="form-select w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm"
                        x-model="form.otro" :disabled="readOnlyMode" @change="validarOtro($event)">
                        <option value="no">No</option>
                        <option value="cancelacion">Cancelación de servicio</option>
                        <option value="baja_temporal">Baja temporal</option>
                    </select>
                    <p x-show="otroError" x-text="otroError" class="text-xs text-red-600 mt-1"></p>
                </div>
                <div x-show="form.prepay==='si'" x-cloak>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Meses (1–12)</label>
                    <select class="form-select w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm"
                        x-model.number="form.prepay_months" :disabled="readOnlyMode || form.prepay!=='si'" @change="inputChanged()">
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                        <option value="5">5</option>
                        <option value="6">6</option>
                        <option value="7">7</option>
                        <option value="8">8</option>
                        <option value="9">9</option>
                        <option value="10">10</option>
                        <option value="11">11</option>
                        <option value="12">12</option>
                    </select>
                </div>
                <div x-show="form.prepay==='si'" x-cloak>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Total adelanto</label>
                    <input type="text" readonly class="form-input w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm"
                        :value="moneda(totales.prepay_total || 0)">
                    <p class="text-[11px]" :class="prepayError ? 'text-red-600' : 'text-gray-500'" x-text="prepayError || prepayLegend"></p>
                </div>
                <p x-show="reanudaBaja && form.otro === 'no'" x-cloak class="text-sm text-indigo-700 col-span-2">
                    Al pagar se termina la baja temporal y se cobra la mensualidad de este mes. Su siguiente mensualidad corresponde al mes siguiente.
                </p>
                <div x-show="form.otro==='baja_temporal'" x-cloak>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Meses baja (1–6)</label>
                    <select class="form-select w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm"
                        x-model.number="form.baja_temporal_months" :disabled="readOnlyMode || form.otro!=='baja_temporal'" @change="inputChanged()">
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                        <option value="5">5</option>
                        <option value="6">6</option>
                    </select>
                </div>
                <p x-show="form.otro === 'baja_temporal' && prepayActivo" class="text-sm text-green-700 col-span-2">
                    La baja temporal iniciará el mes siguiente a <strong x-text="prepayHastaLabel"></strong>, cuando termine el adelanto. Desde entonces se contarán los meses elegidos.
                </p>
                <div x-show="form.otro==='cancelacion'" x-cloak>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">¿Entregó el equipo?</label>
                    <select class="form-select w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm"
                        x-model="form.cancelacion_equipo" :disabled="readOnlyMode">
                        <option value="no">No</option>
                        <option value="si">Sí</option>
                    </select>
                </div>
                <div x-show="form.otro==='cancelacion'" x-cloak class="col-span-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Motivo de cancelación</label>
                    <input type="text" maxlength="200" placeholder="Motivo..."
                        class="form-input w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm focus:border-indigo-400 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                        x-model.trim="form.cancelacion_motivo" :disabled="readOnlyMode">
                </div>
                <div x-show="form.otro==='cancelacion'" x-cloak>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Monto a cobrar</label>
                    <input type="number" step="0.01" min="0" placeholder="0.00"
                        class="form-input w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm focus:border-indigo-400 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                        x-model.number="form.cancelacion_monto" :disabled="readOnlyMode" @input="inputChanged(true)">
                </div>
            </div>

           <div>
    <div class="flex items-center justify-between mb-1">
        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
            Quién cobró
        </label>
        <a href="{{ route('profile.edit') }}#cobradores"
           class="text-xs text-indigo-500 hover:text-indigo-700 hover:underline">
            Gestionar cobradores
        </a>
    </div>
    <div class="grid grid-cols-3 sm:grid-cols-5 gap-1.5">
        <template x-for="(c, idx) in cobradores" :key="c.id">
            <button type="button"
                class="inline-flex flex-col items-center justify-center gap-1 rounded-lg border px-1 py-2 text-xs font-semibold transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-300 disabled:cursor-not-allowed disabled:opacity-50"
                :class="form.cobro === c.nombre ? 'bg-indigo-600 text-white border-indigo-600 shadow' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 border-gray-300 dark:border-gray-600 hover:border-indigo-400'"
                :disabled="readOnlyMode" @click="form.cobro = c.nombre; inputChanged(true)">
               <span class="block text-2xl font-bold leading-none mb-1.5"
      :class="form.cobro === c.nombre ? 'text-white' : 'text-gray-700 dark:text-gray-100'">
    <span x-text="c.nombre.charAt(0).toUpperCase()"></span>
</span>
                <span x-text="c.nombre"></span>
            </button>
        </template>
    </div>
</div>
        </div>
    </div>      
                             <!-- <div class="flex items-end justify-end md:justify-start gap-2">
                                <button class="btn btn-secondary" @click="openHistorial()">Historial</button>
                                <button class="btn btn-secondary" @click="toggleEditor()"
                                    x-text="editMode ? 'Cerrar editor de plantilla' : 'Editar plantilla'"></button>
                                <button class="btn btn-secondary" @click="resetLayout()">Restablecer</button> 
                                < <button class="btn btn-secondary" @click="saveAsDefault()">Guardar como predeterminado</button> 
                                    x-text="editMode ? 'Cerrar editor' : 'Editar plantilla'"></button> 
                                <button class="btn btn-secondary" x-show="editMode" @click="resetLayout()">Restablecer</button>
                                <button class="btn btn-secondary" x-show="editMode" @click="saveAsDefault()">Guardar cambios</button>
                                <button class="btn btn-danger" @click="openConfirm()">Exportar a PDF</button>
                            </div>  NO ELIMINAR, SIRVE PARA EDITAR LA PLANTILLA      -->

  <div class="flex flex-col items-center justify-center gap-3 bg-gray-50 dark:bg-gray-700 rounded-xl p-5 shadow-inner">
    <h3 class="text-sm font-bold uppercase tracking-wider text-gray-400 dark:text-gray-300">Acciones</h3>

    <a class="btn btn-secondary w-full text-center shadow hover:shadow-md hover:brightness-110 active:scale-95 transition-all duration-150" href="{{ route('admin.pagos.historial') }}">📋 Historial</a>

    <button class="btn btn-success w-full shadow hover:shadow-md hover:brightness-110 active:scale-95 transition-all duration-150" @click="openDiscountModal()">🏷️ Aplicar Descuento</button>

    <button class="btn btn-warning w-full shadow hover:shadow-md hover:brightness-110 active:scale-95 transition-all duration-150"
        :disabled="readOnlyMode" @click="toggleManualEdit()"
        x-text="manualEditEnabled ? '🔒 Modificar total' : '✏️ Modificar total'"></button>

    <div class="w-full" x-show="manualEditEnabled" x-cloak>
        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Total (editable)</label>
        <input type="number" step="0.01" min="0"
            class="form-input w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm focus:border-indigo-400 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
            x-model.number="manualTotal" :disabled="readOnlyMode" @input="applyManualTotal()" @click="$event.target.select()">

        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1 mt-3">Motivo</label>
        <input type="text" maxlength="250" placeholder="Especifica el motivo..."
            class="form-input w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm focus:border-indigo-400 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
            x-model.trim="manualReason" :disabled="readOnlyMode" @input="manualEditError = ''" @click="$event.target.select()">
        <p class="text-xs text-red-600 mt-1" x-show="manualEditError" x-text="manualEditError"></p>
    </div>

    <button class="btn btn-primary w-full shadow hover:shadow-md hover:brightness-110 active:scale-95 transition-all duration-150" :class="{ 'opacity-50 cursor-not-allowed': loadingClient }" :disabled="loadingClient" @click="!loadingClient && metodoValido() && openConfirm('ticket')" x-text="loadingClient ? '⏳ Cargando datos...' : '🧾 Imprimir Ticket'"></button>
<!-- para que aparezca de nuevo el boton imprimir recibo borrar el display -->
    <button style="display: none !important;" class="btn btn-danger w-full shadow hover:shadow-md hover:brightness-110 active:scale-95 transition-all duration-150" :disabled="loadingClient" @click="!loadingClient && metodoValido() && openConfirm('receipt')">🖨️ Imprimir Recibo</button>
</div>
</div>

    <!-- Modal de Descuento -->
    <div x-show="discountModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 not-print">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-96">
            <div class="px-5 pt-5 pb-3 border-b border-gray-200 dark:border-gray-700">
                <div class="text-sm font-semibold text-gray-800 dark:text-gray-100 uppercase tracking-wider">
                    Aplicar Descuento
                </div>
            </div>
            <div class="px-5 py-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Monto del descuento</label>
                <input type="number" step="0.01" min="0" placeholder="0.00"
                    class="form-input w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm focus:border-indigo-400 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                    x-model.number="discountAmount">
                <p class="text-xs text-gray-500 mt-2">Este monto se restará del total a pagar</p>
            </div>
            <div class="px-5 pb-4 flex justify-end gap-2">
                <button class="btn btn-secondary" @click="discountModalOpen = false">Cancelar</button>
                <button class="btn btn-primary" @click="applyDiscount()">Aplicar</button>
            </div>
        </div>
    </div>

<!-- Información de Adeudos -->
<div x-show="adeudo && adeudo.pendiente>0" class="mt-4 mb-4 p-4 bg-red-50 border border-red-200 rounded-lg not-print">
    <div class="flex items-center gap-2 mb-2">
        <svg class="w-5 h-5 text-red-600" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
        </svg>
        <h3 class="text-lg font-semibold text-red-800">Información de Adeudos</h3>
    </div>
    <div class="text-sm text-red-700">
        <p class="mb-1">
            <strong>Cliente con adeudos:</strong>
            <span x-show="manualEditEnabled" x-text="manualReason || '—'"></span>
            <span x-show="!manualEditEnabled" x-text="adeudoTexto()"></span>
        </p>
        <p class="mb-1">
            <strong>Total a pagar incluyendo adeudos:</strong> 
            <span class="font-bold text-red-900" x-text="moneda(totales.total)"></span>
        </p>
        <p class="mb-1" x-show="appliedDiscount > 0">
            <strong>Descuento aplicado:</strong> 
            <span class="font-bold text-red-900" x-text="moneda(appliedDiscount)"></span>
           <button 
            @click="removeDiscount()" 
            class="ml-2 inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium 
                    bg-red-100 text-red-700 border border-red-300 rounded-md 
                    hover:bg-red-200 hover:text-red-900 hover:border-red-400 
                    active:bg-red-300 transition-all duration-150 cursor-pointer">
            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
            </svg>
            Eliminar
            </button>
        </p>
    </div>
</div>

<!-- Información de Pagos al Corriente -->
<div x-show="(!adeudo || adeudo.pendiente <= 0) && (pagadoMesActual || alCorriente || (adeudo !== null && adeudo.meses <= 0 && adeudo.pendiente <= 0))" class="mt-4 mb-4 p-4 bg-green-50 border border-green-200 rounded-lg not-print">
    <div class="flex items-center gap-2 mb-2">
        <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
        </svg>
        <h3 class="text-lg font-semibold text-green-800">Información de Pagos</h3>
    </div>
    <div class="text-sm text-green-700">
        {{-- Cliente nuevo con primer pago programado a un mes futuro --}}
        <template x-if="esPrimerPagoPendiente()">
            <div>
                <p>
                    <strong>Cliente nuevo:</strong>
                    su primer pago es hasta <strong x-text="primerPagoMesLabel()"></strong>.
                </p>
                <p class="mt-1 font-semibold text-green-900">
                    Total a pagar este mes: $0.00
                    <span class="font-normal" x-show="primerPagoMonto > 0"
                          x-text="'· Primer pago: $' + Number(primerPagoMonto).toFixed(2)"></span>
                </p>
            </div>
        </template>

        <template x-if="!esPrimerPagoPendiente()">
            <div>
                <p>
                    <strong>Cliente con pagos en regla:</strong>
                    <span x-show="!alCorriente">Sus pagos están al corriente</span>
                    <span x-show="alCorriente && descripcionManual" x-text="descripcionManual"></span>
                    <span x-show="alCorriente && !descripcionManual">Cubierto este mes</span>
                </p>
                <p x-show="alCorriente" class="mt-1 font-semibold text-green-900">Total a pagar este mes: $0.00</p>
            </div>
        </template>
    </div>
</div>

<div x-show="prepayActivo" class="mt-4 mb-4 p-4 bg-green-50 border border-green-200 rounded-lg not-print">
    <div class="flex items-center gap-2 mb-2">
        <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
        </svg>
        <h3 class="text-lg font-semibold text-green-800">Pago adelantado activo</h3>
    </div>
    <div class="text-sm text-green-700">
        <p>
            <strong>Este usuario ha adelantado su pago hasta</strong>
            <span class="font-bold text-green-900" x-text="prepayHastaLabel || '—'"></span>
        </p>
    </div>
</div>
<br> 
                          {{-- <div class="flex items-end justify-end md:justify-start gap-2">
                             <button class="btn btn-secondary" @click="toggleEditor()"
                                x-text="editMode ? 'Cerrar editor de plantilla' : 'Editar plantilla'"></button>
                            <button class="btn btn-secondary" @click="resetLayout()">Restablecer</button>
                            <button class="btn btn-secondary" @click="saveAsDefault()">Guardar como predeterminado</button>
                        </div>  no eliminar este apartado, nos funciona para guardar la plantilla   --}}

                    <div class="mt-6 print-sheet" x-ref="sheet" x-show="layoutReady" x-cloak>
                        <div x-show="saveConfirmOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 not-print">
                            <div class="bg-white dark:bg-gray-800 rounded shadow p-6 w-96">
                                <div class="text-lg font-semibold mb-4">¿Desea guardar la información antes de generar el <span x-text="printType === 'ticket' ? 'ticket' : 'recibo'"></span>?</div>
                                <div class="flex justify-end gap-2">
                                    <button class="btn btn-secondary" @click="confirmSaveNo()" :disabled="isSaving">No</button>
                                    <button class="btn btn-primary flex items-center gap-2" @click="confirmSaveYes()" :disabled="isSaving">
                                        <template x-if="isSaving">
                                            <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                        </template>
                                        Sí
                                    </button>
                                </div>
                            </div>
                        </div>
                        <template x-teleport="body">
                        <div x-show="printFailOpen"
                             @keydown.escape.window="if (printFailOpen) printFailOpen = false"
                             @click.self="printFailOpen = false"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0"
                             x-transition:enter-end="opacity-100"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100"
                             x-transition:leave-end="opacity-0"
                             x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 not-print p-4">
                            <div x-show="printFailOpen"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 scale-75"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 role="dialog" aria-modal="true" aria-label="Error al registrar el pago"
                                 class="relative bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-sm p-8 text-center">
                                <button type="button" aria-label="Cerrar ventana de error"
                                        class="absolute top-3 right-3 inline-flex items-center justify-center w-9 h-9 rounded-full text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-red-500"
                                        @click="printFailOpen = false">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                                <div class="mx-auto mb-5 flex items-center justify-center w-20 h-20 rounded-full border-[3px] border-red-400">
                                    <svg class="w-10 h-10 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </div>
                                <div class="text-2xl font-bold text-gray-800 dark:text-gray-100 mb-2">Error</div>
                                <div class="text-base text-gray-600 dark:text-gray-300 mb-6" x-text="printFailMsg || 'No se pudo registrar el pago. Intenta de nuevo.'"></div>
                                <button type="button" class="w-full py-2.5 rounded-lg bg-red-500 hover:bg-red-600 text-white font-medium transition-colors" @click="printFailOpen = false">Cerrar</button>
                            </div>
                        </div>
                        </template>
                        <div x-show="metodoModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 not-print">
                            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-96">
                                <div class="px-5 pt-5 pb-3 border-b border-gray-200 dark:border-gray-700">
                                    <div class="text-sm font-semibold text-gray-800 dark:text-gray-100 uppercase tracking-wider">
                                        Método de pago requerido
                                    </div>
                                </div>
                                <div class="px-5 py-4 text-sm text-gray-700 dark:text-gray-200">
                                    Por favor selecciona un método de pago antes de imprimir el ticket o el recibo.
                                </div>
                                <div class="px-5 pb-4 flex justify-end">
                                    <button class="btn btn-primary" @click="metodoModalOpen = false">Entendido</button>
                                </div>
                            </div>
                        </div>
                        
                        <template x-if="editMode">
                            <div class="text-xs text-gray-500 mb-2 not-print">Arrastra las imágenes para acomodarlas. Se guardará tu plantilla.</div>
                        </template>
                        <div class="sheet-abs">
                            @php $logoImg = public_path('images/logo.png'); @endphp
                            @if (file_exists($logoImg))
                            <div class="abs-img"
                                 :style="'left:'+layout.logo.left+'px; top:'+layout.logo.top+'px; width:'+layout.logo.w+'px'"
                                 :class="editMode ? 'draggable' : ''"
                                 @mousedown="startDrag('logo', $event)" @touchstart.prevent="startDrag('logo', $event.touches[0])">
                                <img src="{{ asset('images/logo.png') }}" class="block w-full h-auto" alt="Control Internet">
                                <template x-if="editMode">
                                    <span class="resize-handle" @mousedown.stop="startResize('logo', $event)" @touchstart.stop.prevent="startResize('logo', $event.touches[0])"></span>
                                </template>
                            </div>
                            @endif
                            <div class="abs-text"
                                 :style="'left:'+layout.mes.left+'px; top:'+layout.mes.top+'px; width:'+layout.mes.w+'px'"
                                 :class="editMode ? 'draggable text-box' : 'text-box'"
                                 @mousedown="startDrag('mes', $event)" @touchstart.prevent="startDrag('mes', $event.touches[0])">
                                <div class="text-3xl font-extrabold tracking-wide opacity-80 text-center" x-text="mesEnCurso()"></div>
                                <template x-if="editMode">
                                    <span class="resize-handle" @mousedown.stop="startResize('mes', $event)" @touchstart.stop.prevent="startResize('mes', $event.touches[0])"></span>
                                </template>
                            </div>
                            @php $sello = public_path('images/sello.png'); @endphp
                            @if (file_exists($sello))
                            <div class="abs-img"
                                 :style="'left:'+layout.sello.left+'px; top:'+layout.sello.top+'px; width:'+layout.sello.w+'px'"
                                 :class="editMode ? 'draggable' : ''"
                                 @mousedown="startDrag('sello', $event)" @touchstart.prevent="startDrag('sello', $event.touches[0])">
                                <img src="{{ asset('images/sello.png') }}" class="block w-full h-auto opacity-60" alt="Sello">
                                <template x-if="editMode">
                                    <span class="resize-handle" @mousedown.stop="startResize('sello', $event)" @touchstart.stop.prevent="startResize('sello', $event.touches[0])"></span>
                                </template>
                            </div>
                            @endif
                            @php $alerta = public_path('images/recibo-alerta.png'); @endphp
                            @if (file_exists($alerta))
                            <div class="abs-img"
                                 :style="'left:'+layout.alerta.left+'px; top:'+layout.alerta.top+'px; width:'+layout.alerta.w+'px'"
                                 :class="editMode ? 'draggable' : ''"
                                 @mousedown="startDrag('alerta', $event)" @touchstart.prevent="startDrag('alerta', $event.touches[0])">
                                <img src="{{ asset('images/recibo-alerta.png') }}" class="block w-full h-auto" alt="Contacto">
                                <template x-if="editMode">
                                    <span class="resize-handle" @mousedown.stop="startResize('alerta', $event)" @touchstart.stop.prevent="startResize('alerta', $event.touches[0])"></span>
                                </template>
                            </div>
                            @endif
                            @php $cuenta = public_path('images/cuenta.png'); @endphp
                            @if (file_exists($cuenta))
                            <div class="abs-img"
                                 :style="'left:'+layout.cuenta.left+'px; top:'+layout.cuenta.top+'px; width:'+layout.cuenta.w+'px'"
                                 :class="editMode ? 'draggable' : ''"
                                 @mousedown="startDrag('cuenta', $event)" @touchstart.prevent="startDrag('cuenta', $event.touches[0])">
                                <img src="{{ asset('images/cuenta.png') }}" class="block w-full h-auto" alt="Cuenta bancaria">
                                <template x-if="editMode">
                                    <span class="resize-handle" @mousedown.stop="startResize('cuenta', $event)" @touchstart.stop.prevent="startResize('cuenta', $event.touches[0])"></span>
                                </template>
                            </div>
                            @endif
                            @php $reportes = public_path('images/reportes.png'); @endphp
                            @if (file_exists($reportes))
                            <div class="abs-img"
                                 :style="'left:'+layout.reportes.left+'px; top:'+layout.reportes.top+'px; width:'+layout.reportes.w+'px'"
                                 :class="editMode ? 'draggable' : ''"
                                 @mousedown="startDrag('reportes', $event)" @touchstart.prevent="startDrag('reportes', $event.touches[0])">
                                <img src="{{ asset('images/reportes.png') }}" class="block w-full h-auto" alt="Reportes teléfono">
                                <template x-if="editMode">
                                    <span class="resize-handle" @mousedown.stop="startResize('reportes', $event)" @touchstart.stop.prevent="startResize('reportes', $event.touches[0])"></span>
                                </template>
                            </div>
                            @endif
                            @php $wha = public_path('images/wha.png'); @endphp
                            @if (file_exists($wha))
                            <div class="abs-img"
                                 :style="'left:'+layout.wha.left+'px; top:'+layout.wha.top+'px; width:'+layout.wha.w+'px'"
                                 :class="editMode ? 'draggable' : ''"
                                 @mousedown="startDrag('wha', $event)" @touchstart.prevent="startDrag('wha', $event.touches[0])">
                                <img src="{{ asset('images/wha.png') }}" class="block w-full h-auto" alt="WhatsApp">
                                <template x-if="editMode">
                                    <span class="resize-handle" @mousedown.stop="startResize('wha', $event)" @touchstart.stop.prevent="startResize('wha', $event.touches[0])"></span>
                                </template>
                            </div>
                            @endif
                        </div>

                        <div class="receipt">
                            <div class="ref-number" x-show="ref.numero">
                                <span x-text="refNumberPad()"></span>
                            </div>
                            <div class="text-right text-xs text-gray-500">Copia: COBRADOR</div>
                            <div class="receipt-head"></div>
                            <div class="flex justify-end">
                                <div class="id-band">
                                    <span class="font-bold">ID</span>
                                    <span class="font-bold" x-text="form.numero || '—'"></span>
                                </div>
                            </div>
                            <div class="receipt-grid">
                                <div x-show="(!adeudo || adeudo.pendiente <= 0) && (pagadoMesActual || alCorriente || (adeudo !== null && adeudo.meses <= 0 && adeudo.pendiente <= 0))">Estatus</div><div x-show="(!adeudo || adeudo.pendiente <= 0) && (pagadoMesActual || alCorriente || (adeudo !== null && adeudo.meses <= 0 && adeudo.pendiente <= 0))">Pagado</div>
                                <div>Nombre</div><div x-text="datos.nombre || '—'"></div>
                                <div>Mes</div><div x-text="mesEnCursoCompleto()"></div>
                                <div>Mensualidad de Internet</div><div x-text="moneda(datos.mensualidad)"></div>
                                <div>Otros</div><div x-text="otroLabel()"></div>
                                <div x-show="form.otro==='cancelacion' && form.cancelacion_motivo">Motivo cancelación</div><div x-show="form.otro==='cancelacion' && form.cancelacion_motivo" x-text="form.cancelacion_motivo"></div>
                                <div x-show="form.otro==='cancelacion' && form.cancelacion_equipo==='si'">Equipo</div><div x-show="form.otro==='cancelacion' && form.cancelacion_equipo==='si'">Se entregó equipo</div>
                                <div>Importe</div><div x-text="moneda(bajaTemporalImporte())"></div>
                                <div x-show="appliedDiscount > 0">Descuento</div><div x-show="appliedDiscount > 0" x-text="moneda(appliedDiscount)"></div>
                                <div>Recargo</div><div x-text="form.recargo === 'si' ? 'SI' : 'NO'"></div>
                                <div class="hidden" x-show="adeudo && Number(adeudo.meses||0) > 0">Período adeudo</div><div class="hidden" x-show="adeudo && Number(adeudo.meses||0) > 0" x-text="adeudoPeriodoLabel() || '—'"></div>
                                <div class="hidden">Su pago anterior</div><div class="hidden" x-text="moneda(form.pago_anterior || 0)"></div>
                                <div class="hidden">Fecha de pago anterior</div><div class="hidden" x-text="pagoAnteriorFecha || '—'"></div>
                                <div>Total a pagar en número</div><div x-text="moneda(totales.total)"></div>
                                <div class="col-span-1">Total a pagar en letra</div><div class="col-span-1" x-text="totales.letra"></div>
                                <div>Método de pago</div><div x-text="form.metodo || '—'"></div>
                                <div class="cobro-row">Cobro</div><div class="cobro-row" x-text="form.cobro || '—'"></div>
                                <div>Fecha</div><div x-text="fecha()"></div>
                                <div>Hora</div><div x-text="hora()"></div>
                            </div>
                        </div>

                        <div class="divider-line"></div>

                        <div class="receipt client-receipt">
                            <div class="ref-number" x-show="ref.numero">
                                <span x-text="refNumberPad()"></span>
                            </div>
                            <div class="text-right text-xs text-gray-500">Copia: CLIENTE</div>
                            <div class="receipt-head"></div>
                            <div class="flex justify-end">
                                <div class="id-band">
                                    <span class="font-bold">ID</span>
                                    <span class="font-bold" x-text="form.numero || '—'"></span>
                                </div>
                            </div>
                           <div class="receipt-grid" :class="form.prepay === 'si' ? 'prepay-active' : ''">
                                <div x-show="(!adeudo || adeudo.pendiente <= 0) && (pagadoMesActual || alCorriente || (adeudo !== null && adeudo.meses <= 0 && adeudo.pendiente <= 0))">Estatus</div><div x-show="(!adeudo || adeudo.pendiente <= 0) && (pagadoMesActual || alCorriente || (adeudo !== null && adeudo.meses <= 0 && adeudo.pendiente <= 0))">Pagado</div>
                                <div>Nombre</div><div x-text="datos.nombre || '—'"></div>
                                <div>Mes</div><div x-text="mesEnCursoCompleto()"></div>
                                <div>Mensualidad de Internet</div><div x-text="moneda(datos.mensualidad)"></div>
                                <div>Otros</div><div x-text="otroLabel()"></div>
                                <div x-show="form.otro==='cancelacion' && form.cancelacion_motivo">Motivo cancelación</div><div x-show="form.otro==='cancelacion' && form.cancelacion_motivo" x-text="form.cancelacion_motivo"></div>
                                <div x-show="form.otro==='cancelacion' && form.cancelacion_equipo==='si'">Equipo</div><div x-show="form.otro==='cancelacion' && form.cancelacion_equipo==='si'">Se entregó equipo</div>
                                <div>Importe</div><div x-text="moneda(bajaTemporalImporte())"></div>
                                <div x-show="appliedDiscount > 0">Descuento</div><div x-show="appliedDiscount > 0" x-text="moneda(appliedDiscount)"></div>
                                <div>Recargo</div><div x-text="form.recargo === 'si' ? 'SI' : 'NO'"></div>
                                <div class="hidden" x-show="adeudo && Number(adeudo.meses||0) > 0">Período adeudo</div><div class="hidden" x-show="adeudo && Number(adeudo.meses||0) > 0" x-text="adeudoPeriodoLabel() || '—'"></div>
                                <div class="hidden">Su pago anterior</div><div class="hidden" x-text="moneda(form.pago_anterior || 0)"></div>
                                <div class="hidden">Fecha de pago anterior</div><div class="hidden" x-text="pagoAnteriorFecha || '—'"></div>
                                <div>Total a pagar en número</div><div x-text="moneda(totales.total)"></div>
                                <div class="col-span-1">Total a pagar en letra</div><div class="col-span-1" x-text="totales.letra"></div>
                                <div>Método de pago</div><div x-text="form.metodo || '—'"></div>
                                <div class="cobro-row">Cobro</div><div class="cobro-row" x-text="form.cobro || '—'"></div>
                                <div>Fecha</div><div x-text="fecha()"></div>
                                <div>Hora</div><div x-text="hora()"></div>
                            </div>
                            <div class="footer-note">
                                Horario de atención en pagos: Lunes a Viernes de 9:00 am a 5:00 pm, sabado y domingo 9:00 am a 3:00 pm<br>
                                Recuerda que del 1 al 7 de mes se realizan los pagos correctamente, posterior a eso se cobrarán cargos por costo de reconexión.
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Columna Derecha: Sidebar de Morosos (oculto) -->
                <div class="lg:col-span-1 not-print mt-4 lg:mt-0 hidden">
                    <!-- Morosos -->
                    <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
                        <!-- Header -->
                        <div class="py-3 px-4 text-white" style="background:linear-gradient(135deg,#16a34a,#15803d);border-radius:0.75rem 0.75rem 0 0">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:rgba(255,255,255,.15)">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-bold leading-tight">Morosos</h3>
                                        <p class="text-xs" style="color:rgba(255,255,255,.7)">Excluye mes actual</p>
                                    </div>
                                </div>
                                <div class="text-right" style="background:rgba(255,255,255,.15);border-radius:0.5rem;padding:0.375rem 0.625rem">
                                    <div class="text-xs" style="color:rgba(255,255,255,.7)">Total</div>
                                    <div class="font-bold text-base leading-tight" x-text="morosos.length"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-body p-3 overflow-y-auto" style="max-height: calc(100vh - 420px);">
                            <!-- Loading -->
                            <template x-if="loadingMorosos">
                                <div class="text-center py-5">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Cargando...</span>
                                    </div>
                                    <p class="mt-3 text-muted small">Cargando...</p>
                                </div>
                            </template>

                            <template x-for="m in paginatedMorosos" :key="m.numero">
                                <div class="relative flex items-center gap-2 bg-white dark:bg-gray-800 rounded-lg border border-gray-100 dark:border-gray-700 hover:border-red-200 hover:shadow-md transition-all duration-200 overflow-hidden mb-1.5">
                                    <!-- Barra lateral -->
                                    <div class="absolute left-0 top-0 bottom-0 w-1 flex-shrink-0" style="background:linear-gradient(to bottom,#ef4444,#e11d48)"></div>

                                    <!-- Botón principal (ocupa casi todo el ancho) -->
                                    <button @click="form.numero = m.numero; buscar()"
                                        class="flex-1 text-left pl-4 pr-2 py-2.5 min-w-0">
                                        <div class="flex items-center gap-2 mb-0.5">
                                            <!-- Número -->
                                            <span class="text-xs font-bold px-1.5 py-0.5 rounded-md flex-shrink-0"
                                                  style="background:#eef2ff;color:#4338ca" x-text="'#' + m.numero"></span>
                                            <!-- Nombre -->
                                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-100 truncate" x-text="m.nombre"></span>
                                        </div>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <svg class="w-3 h-3 flex-shrink-0" style="color:#f59e0b" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span class="text-xs text-gray-400 truncate" x-text="m.desde_periodo"></span>
                                        </div>
                                    </button>

                                    <!-- Monto -->
                                    <span class="flex-shrink-0 text-xs font-bold text-white px-2 py-1 rounded-lg mr-1"
                                          style="background:linear-gradient(135deg,#ef4444,#dc2626)"
                                          x-text="moneda(m.pendiente)"></span>

                                    <!-- Transferencia -->
                                    <button @click="confirmarTransferencia(m)"
                                        class="flex-shrink-0 mr-2 p-1.5 rounded-lg text-white transition-opacity"
                                        style="background:linear-gradient(135deg,#10b981,#059669)"
                                        title="Marcar transferencia recibida">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </button>
                                </div>
                            </template>

                            <template x-if="!loadingMorosos && morosos.length === 0">
                                <div class="py-12 text-center space-y-3" role="status" aria-live="polite">
                                    <div class="inline-flex items-center justify-center w-16 h-16 bg-green-100 dark:bg-green-900/30 rounded-full">
                                        <svg class="w-8 h-8 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </div>
                                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">¡Excelente noticia!</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">No hay clientes con deudas históricas</p>
                                </div>
                            </template>
                        </div>

                        <!-- Paginación -->
                        <div class="p-3 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/30">
                            <div class="flex flex-col gap-3">
                                <!-- Información de paginación -->
                                <div class="text-xs text-gray-600 dark:text-gray-400 text-center font-medium">
                                    Mostrando <span class="text-gray-900 dark:text-white" x-text="startIndex"></span> - <span class="text-gray-900 dark:text-white" x-text="endIndex"></span> de <span class="text-gray-900 dark:text-white font-bold" x-text="morosos.length"></span> clientes
                                </div>
                                
                                <!-- Controles de paginación -->
                                <div class="flex items-center justify-between">
                                    <button @click="previousPage()" :disabled="currentPage === 1" class="flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-xl border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 disabled:opacity-40 disabled:cursor-not-allowed hover:bg-white dark:hover:bg-gray-700 hover:shadow-sm transition-all duration-200">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                                        </svg>
                                        Anterior
                                    </button>
                                    
                                    <div class="flex items-center gap-1">
                                        <template x-for="page in totalPages" :key="page">
                                            <button @click="goToPage(page)"
                                                class="w-7 h-7 text-xs font-bold rounded-lg flex items-center justify-center transition-all duration-150"
                                                :style="page === currentPage
                                                    ? 'background:linear-gradient(135deg,#16a34a,#15803d);color:#fff'
                                                    : 'background:#fff;color:#374151;border:1px solid #e5e7eb'">
                                                <span x-text="page"></span>
                                            </button>
                                        </template>
                                    </div>
                                    
                                    <button @click="nextPage()" :disabled="currentPage === totalPages" class="flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-xl border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 disabled:opacity-40 disabled:cursor-not-allowed hover:bg-white dark:hover:bg-gray-700 hover:shadow-sm transition-all duration-200">
                                        Siguiente
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </button>
                                </div>
                                
                                <!-- Botón de actualizar -->
                                <button @click="fetchMorosos()" class="w-full py-2.5 rounded-xl text-xs font-bold uppercase tracking-wide text-white bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 shadow-md hover:shadow-xl transition-all duration-300 flex items-center justify-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.001 0 01-15.357-2m15.357 2H15"></path></svg>
                                    Actualizar lista
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <!-- Modal transferencia desde morosos -->
    <div x-show="transModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
         @keydown.escape.window="transModal = false">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-sm mx-4" @click.stop>
            <div class="flex items-center justify-between px-5 pt-5 pb-3 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-emerald-100 text-emerald-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </span>
                    <div>
                        <span class="text-sm font-semibold text-gray-800 dark:text-gray-100 uppercase tracking-wider">Transferencia</span>
                        <p class="text-xs text-gray-400" x-text="transCliente.nombre"></p>
                    </div>
                </div>
                <button @click="transModal = false" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="px-5 py-4 space-y-3">
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">ID</span>
                    <span class="font-semibold text-gray-800 dark:text-gray-100" x-text="'#' + transCliente.numero"></span>
                </div>

                <div class="border-t border-gray-100 dark:border-gray-700 pt-3">
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-semibold uppercase tracking-wider text-gray-500">Meses a saldar</label>
                        <button type="button" @click="toggleTransTodos()"
                            class="text-xs text-emerald-600 hover:text-emerald-800 font-medium"
                            x-text="transSeleccionados.length === transMesesList.length ? 'Desmarcar todos' : 'Marcar todos'"></button>
                    </div>
                    <button type="button" @click="transAgregarMesAnterior()"
                        class="w-full mb-1 flex items-center justify-center gap-1 py-1 rounded border border-dashed border-gray-300 text-xs text-gray-500 hover:border-emerald-400 hover:text-emerald-600 transition-colors">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        Agregar mes anterior
                    </button>
                    <div class="space-y-1 max-h-48 overflow-y-auto pr-1">
                        <template x-for="mes in transMesesList" :key="mes.value">
                            <label class="flex items-center gap-2 p-1.5 rounded cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 text-sm">
                                <input type="checkbox" :value="mes.value" x-model="transSeleccionados"
                                    class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-400">
                                <span x-text="mes.label"></span>
                                <span x-show="mes.esAdeudo" class="text-[10px] bg-red-100 text-red-700 px-1 rounded">adeudo</span>
                                <span class="ml-auto text-gray-500 text-xs" x-text="'$' + mes.total.toFixed(2)"></span>
                            </label>
                        </template>
                    </div>
                </div>

                <div class="flex justify-between text-sm bg-emerald-50 dark:bg-emerald-900/20 rounded-lg px-3 py-2">
                    <span class="font-semibold text-gray-700 dark:text-gray-300">Total</span>
                    <span class="font-bold text-emerald-700" x-text="'$' + transTotalSeleccionado().toFixed(2)"></span>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1">Quién registra</label>
                    <select x-model="transCobrador"
                        class="form-select w-full rounded-lg border-gray-300 dark:border-gray-600 shadow-sm text-sm focus:border-emerald-400 focus:ring focus:ring-emerald-200">
                        <option value="">Selecciona...</option>
                        @foreach($cobradores as $c)
                            @if($c->activo)
                                <option value="{{ $c->nombre }}">{{ $c->nombre }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div x-show="transResultado" x-cloak
                    :class="transResultado?.ok ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800'"
                    class="border rounded-lg px-3 py-2 text-sm font-medium" x-text="transResultado?.msg"></div>
            </div>

            <div class="px-5 pb-5 flex flex-col gap-2">
                <button @click="transRegistrar()"
                    :disabled="transGuardando || transSeleccionados.length === 0 || !transCobrador"
                    class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition-all shadow disabled:opacity-50 disabled:cursor-not-allowed">
                    <template x-if="transGuardando">
                        <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 5.373 0 12 12h4z"></path>
                        </svg>
                    </template>
                    <span x-text="transGuardando ? 'Registrando...' : 'Registrar transferencia'"></span>
                </button>
                <button @click="transResultado?.ok ? (fetchMorosos(), transModal = false) : transModal = false"
                    class="w-full px-4 py-2 rounded-lg border border-gray-300 text-sm text-gray-700 hover:bg-gray-50 transition-colors"
                    x-text="transResultado?.ok ? 'Cerrar y actualizar' : 'Cancelar'">
                </button>
            </div>
        </div>
    </div>

    </div>

    <style>
        @media print{
            nav, header, .not-print{display:none!important}
            main, body{background:#fff!important;margin:0!important;padding:0!important;width:210mm;height:297mm;overflow:hidden}
            .print-sheet{padding:0!important;margin:0!important;page-break-inside:avoid;break-inside:avoid;break-after:avoid}
            .py-6,.py-12{padding:0!important}
            .p-6{padding:0!important}
            .shadow-sm,.sm\:rounded-lg,.overflow-hidden{box-shadow:none!important;border-radius:0!important;overflow:visible!important}
            .receipt{border:0!important;border-radius:0!important}
            .divider-line{display:none!important}
            .print-sheet::after{content:'';position:absolute;left:0;right:0;top:calc(33% + 20mm);height:0.6mm;background:#111;z-index:50}
        }
        .print-sheet{position:relative;width:210mm;max-width:none;margin:0 auto;transform:none;height:297mm;background:#fff}       
        .sheet-abs{position:absolute;inset:0;z-index:20;pointer-events:none}
        .receipt{position:relative;height:calc(33% + 20mm);border:1px solid #d1d5db;border-radius:8px;padding:4mm 6mm 2mm 6mm;background:#fff}
        .divider-line{height:0.6mm;background:#111;margin:0}
        .client-receipt{height:calc(67% - 20mm);padding:17mm 10mm 10mm 10mm}
        .ref-number{position:absolute;top:4mm;left:6mm;font-weight:700;font-size:11px;color:#111;z-index:30}
        .client-receipt .ref-number{top:14mm;left:10mm;font-size:14px}
        .id-band{background:#fde047;border:1px solid #eab308;border-radius:4px;padding:2px 8px;display:inline-flex;gap:10px;margin:2px 0;width:fit-content;max-width:60%}
        .client-receipt .id-band{padding:6px 12px;margin:15px 0;font-size:16px}
        .receipt-grid{display:grid;grid-template-columns:auto auto;justify-content:center;gap:2px 8px;font-size:13px;line-height:1.1}
        .client-receipt .receipt-grid{font-size:14px;gap:3px 12px;line-height:1.2}
        .client-receipt .receipt-grid.prepay-active{font-size:12px;gap:3px 12px;line-height:1.2}
        .footer-note { position: absolute; bottom: 8mm; left: 0; right: 0; text-align: center; font-size: 10px; font-weight: 600; color: #4b5563; }
        .cobro-row { padding-bottom: 2mm; }
        .receipt-head img{max-height:120px;object-fit:contain}
        .logo-center{display:inline-block;max-width:680px;width:90%}
        .abs-img,.abs-text{position:absolute;pointer-events:none}
        .draggable{outline:1px dashed #888;pointer-events:auto;cursor:move;background:transparent}
        .text-box{max-width:680px}
        .resize-handle{position:absolute;right:-6px;bottom:-6px;width:14px;height:14px;background:#fff;border:1px solid #666;border-radius:2px;box-shadow:0 0 0 2px rgba(255,255,255,.6);cursor:se-resize}
        @page{size:A4;margin:0}
        html,body{-webkit-print-color-adjust:exact;print-color-adjust:exact}
        /* Responsive (pantallas pequeñas) */
        @media (max-width: 640px){
            .max-w-6xl{ max-width: 100%; padding-left: 0.5rem; padding-right: 0.5rem; }
            .max-w-6xl .p-6 { padding: 0.75rem; }
            .max-w-6xl .grid.md\:grid-cols-3 { grid-template-columns: 1fr; }
            .max-w-6xl .md\:col-span-2 { grid-column: span 1; }
            /* Formulario */
            .max-w-6xl .grid.grid-cols-2 { grid-template-columns: 1fr; }
            .max-w-6xl .col-span-2 { grid-column: span 1; }
            .max-w-6xl .grid.grid-cols-3 { grid-template-columns: 1fr; }
            .max-w-6xl .bg-gray-50.rounded-xl.p-5 { padding: 1rem; }
            .max-w-6xl .form-input, .max-w-6xl .form-select { font-size: 1rem; min-height: 2.75rem; }
            .max-w-6xl label { font-size: 0.75rem; }
            .max-w-6xl .btn { font-size: 0.875rem; padding: 0.75rem; }
            .max-w-6xl .flex.flex-col.items-center { align-items: stretch; }
            .max-w-6xl .flex.flex-col.items-center h3 { text-align: center; }
            /* Recibos */
            .print-sheet{ width: 100%; height: auto; aspect-ratio: auto; margin: 0; padding: 0.5rem; }
            .receipt{ height: auto; min-height: auto; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
            .client-receipt{ height: auto; min-height: auto; padding: 1rem; margin-bottom: 0; }
            .divider-line{ height: 2px; margin: 1rem 0; background: #111; }
            .sheet-abs{ display: none; }
            .receipt-grid{ font-size: 0.875rem; line-height: 1.3; gap: 4px 8px; }
            .client-receipt .receipt-grid{ font-size: 0.875rem; line-height: 1.3; }
            .client-receipt .receipt-grid.prepay-active{ font-size: 0.8rem; }
            .id-band{ margin: 0.5rem 0; padding: 4px 8px; font-size: 0.875rem; max-width: 100%; }
            .client-receipt .id-band{ margin: 0.5rem 0; padding: 4px 8px; font-size: 0.875rem; }
            .receipt-head{ min-height: auto; }
            .footer-note{ position: static; margin-top: 1rem; font-size: 0.75rem; }
            .ref-number{ position: static; margin-bottom: 0.25rem; font-size: 0.75rem; }
            .client-receipt .ref-number{ position: static; margin-bottom: 0.25rem; font-size: 0.75rem; }
        }
    </style>

    <script>
    function pagosRecibo(){
        const toWords = (num) => {
            const unidades = ['','UNO','DOS','TRES','CUATRO','CINCO','SEIS','SIETE','OCHO','NUEVE'];
            const decenas = ['','DIEZ','VEINTE','TREINTA','CUARENTA','CINCUENTA','SESENTA','SETENTA','OCHENTA','NOVENTA'];
            const especiales = {11:'ONCE',12:'DOCE',13:'TRECE',14:'CATORCE',15:'QUINCE'};
            const centenas = ['','CIEN','DOSCIENTOS','TRESCIENTOS','CUATROCIENTOS','QUINIENTOS','SEISCIENTOS','SETECIENTOS','OCHOCIENTOS','NOVECIENTOS'];
            const n = Math.floor(num);
            const c2 = (n) => {
                if(n===0) return 'CERO';
                let s='';
                if(n>=100){ const c=Math.floor(n/100); s+= (c===1 && n%100===0)?'CIEN':centenas[c]; n%=100; if(n) s+=' '; }
                if(n>=10 && n<=15) return s+especiales[n];
                if(n>=16 && n<=19) return s+'DIECI'+unidades[n-10].toLowerCase();
                if(n===20) return s+'VEINTE';
                if(n>20 && n<30) return s+'VEINTI'+unidades[n-20].toLowerCase();
                if(n>=30){ const d=Math.floor(n/10); s+=decenas[d]; n%=10; if(n) s+=' Y '; }
                if(n>0) s+=unidades[n];
                return s;
            };
            const miles = Math.floor(n/1000); const resto = n%1000;
            let txt='';
            if(miles){ txt += miles===1 ? 'MIL' : c2(miles)+' MIL'; if(resto) txt+=' '; }
            txt += c2(resto);
            const cents = Math.round((num - Math.floor(num))*100).toString().padStart(2,'0');
            return txt + ' PESOS';
        };
        const defaultLayout = (()=>{
            const baseDefaults = {
                logo:{ left:60, top:130, w:680 },      // centrado cercano a la división
                mes:{ left:580, top:118, w:180 },      // texto del mes a la derecha
                sello:{ left:600, top:40, w:120 },     // sello parte superior derecha
                alerta:{ left:260, top:146, w:280 },   // banda de contacto bajo el logo
                cuenta:{ left:120, top:430, w:460 },   // datos de cuenta
                reportes:{ left:140, top:470, w:420 },  // teléfono de reportes
                wha:{ left:560, top:460, w:180 }
            };
            const d = localStorage.getItem('reciboLayoutDefault');
            if (d) {
                try {
                    const parsed = JSON.parse(d);
                    const merged = JSON.parse(JSON.stringify(baseDefaults));
                    if (parsed && typeof parsed === 'object') {
                        Object.keys(parsed).forEach(k=>{
                            merged[k] = Object.assign(merged[k]||{}, parsed[k]||{});
                        });
                    }
                    return merged;
                } catch(_) {}
            }
            return baseDefaults;
        })();
        const getDefaultRecargo = () => {
            const today = new Date();
            return today.getDate() >= 8 ? 'si' : 'no';
        };
        return {
            readOnlyMode: false,
            loadingClient: false,
            recargoManual: false,
            otroError: '',
            form:{ numero:'', recargo:getDefaultRecargo(), pago_anterior:0, metodo:'', cobro:'', prepay:'no', prepay_months:6, otro:'no', baja_temporal_months:1, cancelacion_motivo:'', cancelacion_monto:0, cancelacion_equipo:'no' },
            manualEditEnabled: false,
            manualPreviousTotal: null,
            manualTotal: 0,
            manualReason: '',
            manualReasonSaved: '',
            manualEditError: '',
            pagoAnteriorFecha:'',
            datos:{ nombre:'', mensualidad:0 },
            totales:{ total:0, letra:'', prepay_total:0 },
            adeudo: null,
            adeudoCobro: 0,
            adeudoListaMeses: [],
            saldoDespues: null,
            pagadoMesActual: false,
            alCorriente: false,
            primerPagoPeriodo: '',
            primerPagoMonto: 0,
            descripcionManual: '',
            pagarMesSiguiente: false,
            periodoOverride: null,
            prepayActivo: false,
            prepayNextMonth: true,
            prepayHastaLabel: '',
            prepayConfig:{ enabled:{}, matrix:{} },
            prepayError:'',
            morosos: [],
            loadingMorosos: false,
            currentPage: 1,
            transModal: false,
            transCliente: {},
            transMesesList: [],
            transSeleccionados: [],
            transCobrador: '',
            transGuardando: false,
            transResultado: null,
            itemsPerPage: 50,
            cobradores: @json($cobradores),
            cobradoresBg: [
                'background:oklch(0.93 0.03 343);color:oklch(0.45 0.15 343)',
                'background:#dbeafe;color:#1d4ed8',
                'background:#ede9fe;color:#6d28d9',
                'background:#dcfce7;color:#15803d',
                'background:#ffedd5;color:#c2410c',
                'background:#fef9c3;color:#a16207',
                'background:#e0f2fe;color:#0369a1',
                'background:#fce7f3;color:#be185d',
            ],
            discountModalOpen: false,
            discountAmount: 0,
            appliedDiscount: 0,
            get prepayLegend(){
                if(this.form.prepay!=='si') return '';
                const m = this.form.prepay_months||6;
                // Para meses 1-5 no hay descuento
                if(m <= 5) return 'Sin descuento';
                const info = this.prepayConfig.matrix?.[m];
                if(!info) return '';
                return `Descuento ${info.percent}%`;
            },
            get totalPages(){
                return Math.ceil(this.morosos.length / this.itemsPerPage);
            },
            get startIndex(){
                return (this.currentPage - 1) * this.itemsPerPage + 1;
            },
            get endIndex(){
                return Math.min(this.currentPage * this.itemsPerPage, this.morosos.length);
            },
            get paginatedMorosos(){
                const start = (this.currentPage - 1) * this.itemsPerPage;
                return this.morosos.slice(start, start + this.itemsPerPage);
            },
            ref:{ numero:null, id:null, created_at:null },
            saveConfirmOpen:false,
            printFailOpen:false,
            printFailMsg:'',
            isSaving:false,
            printType: 'receipt', // 'ticket' or 'receipt'
            metodoModalOpen:false,
            isPrinting:false,
            historial:[],
            printTimerId:null,
            layoutSaveTimer:null,
            error:'',
            layoutReady:false,
            editMode:false,
            defaultLayoutRef: JSON.parse(JSON.stringify(defaultLayout)),
            layout: (()=>{
                const saved = JSON.parse(localStorage.getItem('reciboLayout') || 'null');
                const base = JSON.parse(JSON.stringify(defaultLayout));
                if (saved && typeof saved === 'object') {
                    Object.keys(saved).forEach(k=>{
                        base[k] = Object.assign(base[k]||{}, saved[k]||{});
                    });
                }
                return base;
            })(),
            dragging:null, dragRef:null, dragStart:{x:0,y:0}, orig:{x:0,y:0},
            _moveB:null, _upB:null, _moveTouchB:null,
            resizing:false, resizeKey:null, resizeStart:{x:0,w:0}, _resizeB:null, _resizeTouchB:null,
            readOnlyMode: false,
            savedOtroLabel: '',
            adeudoTexto(){
                const descripcion = String(this.descripcionManual || this.adeudo?.desde_label || '').trim();
                if (!descripcion) return 'Descripción de adeudo no disponible';
                return /^(enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|setiembre|octubre|noviembre|diciembre)\b/i.test(descripcion)
                    ? `Adeuda desde ${descripcion}` : descripcion;
            },
            moneda(v){ return new Intl.NumberFormat('es-MX',{style:'currency',currency:'MXN'}).format(v||0) },
            hasAdeudos(){
                const a = this.adeudo;
                const pendiente = Number(this.adeudoCobro || (a && a.pendiente ? Number(a.pendiente) : 0) || 0);
                const meses = Number(a && a.meses ? a.meses : 0);
                return (isFinite(pendiente) && pendiente > 0) || (isFinite(meses) && meses > 0);
            },
            bajaTemporalImporte(){
                if (this.form.otro !== 'baja_temporal') return 0;
                const mensualidad = Number(this.datos.mensualidad) || 0;
                const months = Number(this.form.baja_temporal_months || 1);
                const total = mensualidad * 0.2 * Math.min(6, Math.max(1, months));
                return Math.round(total * 100) / 100;
            },
            recargoMonto(){
                if (this.form.recargo !== 'si') return 0;
                const srv = Number(this.adeudo && this.adeudo.recargo ? this.adeudo.recargo : 0) || 0;
                return srv > 0 ? srv : 50;
            },
            manualReasonForPrint(){
                const r = this.manualEditEnabled ? this.manualReason : this.manualReasonSaved;
                const s = String(r || '').trim();
                if (!s) return '';
                return s.length > 40 ? (s.slice(0, 40) + '…') : s;
            },
            otroLabel(){
                if (this.readOnlyMode && this.savedOtroLabel) return this.savedOtroLabel;

                let partes = [];

                if (this.form.otro === 'cancelacion') partes.push('Cancelación de servicio');
                if (this.form.otro === 'baja_temporal') {
                    const m = Number(this.form.baja_temporal_months || 1);
                    partes.push(`Baja temporal (${m} ${m === 1 ? 'mes' : 'meses'})`);
                }
                if (this.form.prepay === 'si') {
                    const m = Number(this.form.prepay_months || 0);
                    partes.push(`Pago adelantado (${m} ${m === 1 ? 'mes' : 'meses'})`);
                }

                // lista_meses ya viene sin el mes en curso, así que si trae algo
                // es que debe 2 meses o más. Si solo debe el mes actual queda
                // vacía y no se imprime nada (el cliente lo leía como si
                // siguiera debiendo después de pagar).
                if (!this.manualEditEnabled && this.adeudoListaMeses && this.adeudoListaMeses.length > 0) {
                    const groups = {};
                    this.adeudoListaMeses.forEach(m => {
                        const p = String(m).split(' ');
                        if (p.length >= 2 && !isNaN(p[p.length - 1])) {
                            const y = p.pop();
                            const name = p.join(' ');
                            if (!groups[y]) groups[y] = [];
                            groups[y].push(name);
                        } else {
                            if (!groups['extra']) groups['extra'] = [];
                            groups['extra'].push(m);
                        }
                    });
                    let fmt = [];
                    Object.keys(groups).forEach(y => {
                        if (y === 'extra') {
                            fmt.push(groups[y].join(', '));
                        } else {
                            fmt.push(groups[y].join(', ') + ' ' + y);
                        }
                    });
                    partes.push(`Adeudos: ${fmt.join(', ')}`);
                }

                const motivo = this.manualReasonForPrint();
                if (motivo) partes.push(motivo);

                return partes.length > 0 ? partes.join(' - ') : 'No';
            },
            _fechaMesBase(){
                if(this.periodoOverride){
                    const [py,pm] = this.periodoOverride.split('-').map(Number);
                    return new Date(py, pm-1, 1);
                }
                const d = this.ref.created_at ? new Date(this.ref.created_at) : new Date();
                // Fijar el día a 1 antes de sumar el mes: evita que un día 29/30/31
                // "desborde" al mes siguiente al que no existe ese día (ej. 31-ago
                // + 1 mes salta a octubre en vez de septiembre).
                if(this.pagarMesSiguiente){ d.setDate(1); d.setMonth(d.getMonth()+1); }
                return d;
            },
            mesEnCurso(){
                const d = this._fechaMesBase();
                const m = d.toLocaleDateString('es-MX',{month:'long'});
                return m.charAt(0).toUpperCase() + m.slice(1);
            },
            mesEnCursoCompleto(){
                const d = this._fechaMesBase();
                return d.toLocaleDateString('es-MX',{month:'long'})+' de '+d.getFullYear();
            },

            // Cliente nuevo cuyo primer pago está programado a un mes futuro:
            // todavía no le toca pagar nada.
            esPrimerPagoPendiente(){
                if (!this.primerPagoPeriodo) return false;
                const h = new Date();
                const mesActual = h.getFullYear()+'-'+String(h.getMonth()+1).padStart(2,'0');
                return this.primerPagoPeriodo > mesActual;
            },
            primerPagoMesLabel(){
                if (!this.primerPagoPeriodo) return '';
                const [y,m] = this.primerPagoPeriodo.split('-').map(Number);
                const d = new Date(y, m-1, 1);
                const s = d.toLocaleDateString('es-MX',{month:'long'})+' de '+y;
                return s.charAt(0).toUpperCase()+s.slice(1);
            },
            fecha(){ const d = this.ref.created_at ? new Date(this.ref.created_at) : new Date(); return d.toLocaleDateString('es-MX',{weekday:'long',year:'numeric',month:'long',day:'numeric'}) },
            hora(){ const d = this.ref.created_at ? new Date(this.ref.created_at) : new Date(); return d.toLocaleTimeString('es-MX') },
            mesYearLabel(d){
                try{
                    if(!(d instanceof Date)) return '';
                    return d.toLocaleDateString('es-MX', { month: 'long', year: 'numeric' });
                }catch(_){
                    return '';
                }
            },
            adeudoPeriodoLabel(){
                try{
                    if(!this.adeudo || !this.adeudo.desde_periodo || !(Number(this.adeudo.meses||0) > 0)) return '';
                    const parts = String(this.adeudo.desde_periodo).split('-');
                    if(parts.length !== 2) return '';
                    const y = Number(parts[0]);
                    const m = Number(parts[1]) - 1;
                    if(!isFinite(y) || !isFinite(m)) return '';
                    const start = new Date(y, m, 1);
                    const end = new Date(start.getTime());
                    end.setMonth(end.getMonth() + (Number(this.adeudo.meses) - 1));
                    const a = this.mesYearLabel(start);
                    const b = this.mesYearLabel(end);
                    if(!a) return b || '';
                    if(!b || a === b) return a;
                    return `${a} a ${b}`;
                }catch(_){
                    return '';
                }
            },
            mesSiguientePago(meses){
                if(!meses) return '';
                const d = this.ref.created_at ? new Date(this.ref.created_at) : new Date();
                d.setDate(1);
                d.setMonth(d.getMonth() + Number(meses) + (this.prepayNextMonth ? 1 : 0));
                const mes = d.toLocaleDateString('es-MX', { month: 'long' });
                const year = d.getFullYear();
                return `${mes} de ${year}`;
            },
            fechaLocal(d){ 
                try{ 
                    if(!d) return ''; 
                    let dt;
                    if (typeof d === 'string' && d.length === 10) {
                        dt = new Date(d + 'T00:00:00');
                    } else {
                        dt = new Date(d);
                    }
                    return dt.toLocaleDateString('es-MX',{year:'numeric',month:'long',day:'numeric'});
                }catch(_){ return String(d) } 
            },
            toggleEditor(){
                this.editMode = !this.editMode;
                if(this.editMode){
                    this._moveB = this._moveHandler.bind(this);
                    this._upB = this._upHandler.bind(this);
                    this._moveTouchB = this._moveTouchHandler.bind(this);
                    this._resizeB = this._resizeHandler.bind(this);
                    this._resizeTouchB = this._resizeTouchHandler.bind(this);
                    document.addEventListener('mousemove', this._moveB);
                    document.addEventListener('mouseup', this._upB);
                    document.addEventListener('touchmove', this._moveTouchB, {passive:false});
                    document.addEventListener('touchend', this._upB);
                    document.addEventListener('mousemove', this._resizeB);
                    document.addEventListener('touchmove', this._resizeTouchB, {passive:false});
                }else{
                    document.removeEventListener('mousemove', this._moveB);
                    document.removeEventListener('mouseup', this._upB);
                    document.removeEventListener('touchmove', this._moveTouchB);
                    document.removeEventListener('touchend', this._upB);
                    document.removeEventListener('mousemove', this._resizeB);
                    document.removeEventListener('touchmove', this._resizeTouchB);
                    this._moveB=this._upB=this._moveTouchB=null;
                    this._resizeB=this._resizeTouchB=null;
                    this.saveLayout();
                }
            },
            resetLayout(){ this.layout = JSON.parse(JSON.stringify(this.defaultLayoutRef)); this.saveLayout(); },
            saveAsDefault(){
                // Guardar en local
                localStorage.setItem('reciboLayoutDefault', JSON.stringify(this.layout));
                this.defaultLayoutRef = JSON.parse(JSON.stringify(this.layout));
                
                // Guardar en servidor
                this.saveServerLayout();
                this.editMode = false;
            },
            layoutSaveDebounced(){
                if(this.layoutSaveTimer){ clearTimeout(this.layoutSaveTimer); }
                this.layoutSaveTimer = setTimeout(()=>{
                    this.saveServerLayout();
                    this.layoutSaveTimer = null;
                }, 500);
            },
            async saveServerLayout(){
                try{
                    const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    await fetch('{{ route('admin.pagos.layout.store') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token
                        },
                        body: JSON.stringify({ layout: this.layout })
                    });
                }catch(_){}
            },
            async loadServerLayout(){
                try{
                    const r = await fetch('{{ route('admin.pagos.layout.get') }}', {
                        headers: {'Accept': 'application/json'}
                    });
                    const j = await r.json();
                    if(j.ok && j.layout){
                        this.layout = j.layout;
                        this.defaultLayoutRef = JSON.parse(JSON.stringify(j.layout));
                        localStorage.setItem('reciboLayoutDefault', JSON.stringify(j.layout));
                        localStorage.setItem('reciboLayout', JSON.stringify(j.layout));
                    }
                }catch(_){}
                this.layoutReady = true;
            },
            saveLayout(){ localStorage.setItem('reciboLayout', JSON.stringify(this.layout)); },
            confirmarTransferencia(m) {
                const MESES = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
                const hoy = new Date();
                const mesActualY = hoy.getFullYear();
                const mesActualM = hoy.getMonth();

                function parsePer(ym) {
                    if (!ym || ym === 'manual') return { y: mesActualY, m: mesActualM };
                    const [y, mo] = ym.split('-').map(Number);
                    return { y, m: mo - 1 };
                }
                function labelMes(y, m0) { return MESES[m0] + ' ' + y; }
                function addMeses(y, m0, n) { const d = new Date(y, m0 + n, 1); return { y: d.getFullYear(), m: d.getMonth() }; }

                this.transCliente = {
                    ...m,
                    storeUrl: '{{ route('admin.pagos.facturas.store') }}'
                };
                this.transResultado = null;
                this.transGuardando = false;
                this.transCobrador = '';

                const { y: y0, m: m0 } = parsePer(m.desde_periodo_raw);
                const meses = m.adeudo_manual > 0 ? Math.max(0, (m.meses_adeudo || 0) - 1) : (m.meses_adeudo || 0);
                const adeudados = [];

                for (let i = 0; i < meses; i++) {
                    const { y, m: mo } = addMeses(y0, m0, i);
                    const value = y + '-' + String(mo + 1).padStart(2, '0');
                    const recargo = (i === 0 && m.recargo > 0) ? m.recargo : 0;
                    adeudados.push({ value, label: labelMes(y, mo), total: m.mensualidad + recargo,
                        esActual: (y === mesActualY && mo === mesActualM), esAdeudo: true });
                }
                if (m.adeudo_manual > 0) {
                    adeudados.unshift({ value: 'manual', label: m.descripcion_manual || 'Adeudo anterior',
                        total: m.adeudo_manual, esActual: false, esAdeudo: true });
                }
                if (adeudados.length === 0) {
                    const value = mesActualY + '-' + String(mesActualM + 1).padStart(2, '0');
                    adeudados.push({ value, label: labelMes(mesActualY, mesActualM), total: m.mensualidad,
                        esActual: true, esAdeudo: false });
                }
                const extras = [];
                for (let i = 5; i >= 1; i--) {
                    const { y, m: mo } = addMeses(y0, m0, -i);
                    extras.push({ value: y + '-' + String(mo + 1).padStart(2, '0'),
                        label: labelMes(y, mo), total: m.mensualidad, esActual: false, esAdeudo: false });
                }
                this.transMesesList = [...extras, ...adeudados];
                this.transSeleccionados = adeudados.filter(x => !x.esActual).map(x => x.value);
                this.transModal = true;
            },
            transTotalSeleccionado() {
                return this.transMesesList.filter(x => this.transSeleccionados.includes(x.value))
                    .reduce((s, x) => s + x.total, 0);
            },
            toggleTransTodos() {
                this.transSeleccionados = this.transSeleccionados.length === this.transMesesList.length
                    ? [] : this.transMesesList.map(x => x.value);
            },
            transAgregarMesAnterior() {
                const primero = this.transMesesList[0];
                if (!primero) return;
                const [y, mo] = primero.value.split('-').map(Number);
                const d = new Date(y, mo - 2, 1);
                const value = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
                if (this.transMesesList.find(x => x.value === value)) return;
                const MESES = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
                this.transMesesList = [{ value, label: MESES[d.getMonth()] + ' ' + d.getFullYear(),
                    total: this.transCliente.mensualidad, esActual: false, esAdeudo: false }, ...this.transMesesList];
            },
            async transRegistrar() {
                if (!this.transSeleccionados.length || !this.transCobrador) return;
                this.transGuardando = true;
                this.transResultado = null;
                const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                const url = this.transCliente.storeUrl;
                const ahora = new Date();
                const fecha = ahora.toLocaleDateString('es-MX', {weekday:'long', year:'numeric', month:'long', day:'numeric'});
                const hora = ahora.toLocaleTimeString('es-MX');
                let ok = 0, err = 0;
                for (const periodo of this.transSeleccionados) {
                    const mes = this.transMesesList.find(x => x.value === periodo);
                    try {
                        const r = await fetch(url, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                            body: JSON.stringify({
                                numero_servicio: this.transCliente.numero,
                                total: mes?.total ?? this.transCliente.mensualidad,
                                payload: {
                                    nombre: this.transCliente.nombre,
                                    mensualidad: this.transCliente.mensualidad,
                                    recargo: (mes?.total ?? 0) > this.transCliente.mensualidad ? 'si' : 'no',
                                    metodo: 'Deposito a cuenta',
                                    cobro: this.transCobrador,
                                    otro: 'no', prepay: 'no', pago_anterior: 0, mes_siguiente: false,
                                    periodo_override: periodo === 'manual' ? null : periodo,
                                    es_adeudo_manual: periodo === 'manual',
                                    label: mes?.label || '', fecha, hora,
                                }
                            })
                        });
                        const j = await r.json();
                        if (r.ok && j?.ok) ok++; else err++;
                    } catch(_) { err++; }
                }
                this.transGuardando = false;
                if (err === 0) {
                    this.transResultado = { ok: true, msg: '✓ ' + ok + ' pago(s) registrado(s) correctamente' };
                } else {
                    this.transResultado = { ok: false, msg: ok + ' registrado(s), ' + err + ' con error' };
                }
            },
            async fetchMorosos(){
                this.loadingMorosos = true;
                try {
                    const today = new Date();
                    today.setDate(1);
                    today.setMonth(today.getMonth() - 1);
                    const month = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0');
                    
                    const response = await fetch('{{ route('admin.dashboard.morosos') }}?month=' + month, {
                        headers: {'Accept': 'application/json'}
                    });
                    const json = await response.json();
                    if(json.ok){
                        this.morosos = json.items || [];
                        this.currentPage = 1; // Reset to first page on new data
                    }
                } catch (error) {
                    console.error('Error loading morosos:', error);
                } finally {
                    this.loadingMorosos = false;
                }
            },
            previousPage(){
                if(this.currentPage > 1){
                    this.currentPage--;
                }
            },
            nextPage(){
                if(this.currentPage < this.totalPages){
                    this.currentPage++;
                }
            },
            goToPage(page){
                if(page >= 1 && page <= this.totalPages){
                    this.currentPage = page;
                }
            },
            async init(){
                await this.loadServerLayout();
                this.fetchMorosos();
                try{
                    const params = new URLSearchParams(window.location.search);
                    const folio = Number(params.get('folio') || '');
                    this.readOnlyMode = (params.get('readonly') || '') === '1';
                    const asTicket = (params.get('ticket') || '') === '1';
                    if(folio && folio>0){
                        (async ()=>{
                            try{
                                const r = await fetch('{{ route('admin.pagos.facturas.by_folio', ['ref'=>'__REF__']) }}'.replace('__REF__', folio),{headers:{'Accept':'application/json'}});
                                const j = await r.json();
                                if(!r.ok || !j?.ok){ return }
                                const d = j.data;
                                this.ref.numero = d.reference_number;
                                this.ref.id = d.id;
                                this.ref.created_at = d.created_at || null;
                                this.form.numero = d.numero_servicio || '';
                                const p = d.payload || {};
                                this.datos.nombre = p.nombre || '';
                                this.datos.mensualidad = Number(p.mensualidad)||0;
                                this.form.recargo = p.recargo || 'no';
                                this.form.pago_anterior = p.pago_anterior || 0;
                                this.pagoAnteriorFecha = p.pago_anterior_fecha || '';
                                this.form.metodo = p.metodo || '';
                                this.form.cobro = p.cobro || '';
                                this.form.otro = p.otro || 'no';
                                this.manualReasonSaved = String(p.manual_total_reason || '').trim();
                        this.form.baja_temporal_months = p.baja_temporal_months || 1;
                                this.form.prepay = p.prepay || 'no';
                                this.form.prepay_months = p.prepay_months || null;
                                this.prepayNextMonth = p.prepay_next_month === true;
                                this.totales.prepay_total = Number(p.prepay_total)||0;
                                const adeudoPendiente = Number(p.adeudo_pendiente || 0);
                                this.descripcionManual = p.adeudo_descripcion || '';
                                this.adeudoListaMeses = p.lista_meses || [];
                                this.adeudo = adeudoPendiente > 0 ? { pendiente: adeudoPendiente, meses: 0, desde_label: p.adeudo_desde_label || this.descripcionManual, recargo: 0, pagado_parcial: 0, lista_meses: this.adeudoListaMeses } : null;
                                this.adeudoCobro = adeudoPendiente > 0 ? adeudoPendiente : 0;
                                this.saldoDespues = null;
                                this.appliedDiscount = Number(p.descuento || 0);
                                this.savedOtroLabel = p.otro_label || '';
                                this.pagarMesSiguiente = !!(p.mes_siguiente);
                                this.periodoOverride = p.periodo_override || null;
                                this.totales.total = Number(d.total) || 0;
                                this.totales.letra = toWords(this.totales.total);
                                if(asTicket){
                                    // Pequeña espera para asegurar layoutReady y cómputos
                                    await new Promise(r=>setTimeout(r,50));
                                    this.printThermal();
                                }else{
                                    await this.doPrintOnce();
                                }
                            }catch(_){}
                        })();
                    }
                }catch(_){}
                // cargar config de pago adelantado
                try{
                    const r = await fetch('{{ route('admin.dashboard.prepay.settings') }}', { headers:{'Accept':'application/json'} });
                    const j = await r.json();
                    if(j?.ok){ this.prepayConfig = j; }
                }catch(_){}
                // Auto-cargar cliente desde URL ?numero=
                try{
                    const params = new URLSearchParams(window.location.search);
                    const numeroUrl = params.get('numero');
                    if(numeroUrl && !this.form.numero){
                        this.form.numero = numeroUrl;
                        await this.buscar();
                        if(Number(params.get('monto_transferencia') || 0) > 0){
                            this.form.metodo = 'Deposito a cuenta';
                        }
                        const periodoTransf = params.get('periodo_transferencia');
                        if(periodoTransf){
                            this.periodoOverride = periodoTransf;
                            this.pagarMesSiguiente = false;
                        }
                    }
                }catch(_){}
            },
            async ensurePrintableReady(){
                const sheet = document.querySelector('.print-sheet');
                if(sheet){
                    sheet.style.transform = 'none';
                    sheet.style.display = 'block';
                    sheet.style.visibility = 'visible';
                }
                const isVisible = (el)=>{
                    if(!el) return false;
                    const st = getComputedStyle(el);
                    return st.display!=='none' && st.visibility!=='hidden' && el.offsetWidth>0 && el.offsetHeight>0;
                };
                let tries = 0;
                while((!this.layoutReady || !isVisible(sheet)) && tries < 200){
                    tries++;
                    await new Promise(r=>setTimeout(r,25));
                }
                if(!this.layoutReady || !isVisible(sheet)){
                    // último intento: forzar visibilidad
                    if(sheet){
                        sheet.style.display = 'block';
                        sheet.style.visibility = 'visible';
                    }
                    await new Promise(r=>setTimeout(r,50));
                    if(!sheet || !isVisible(sheet)){
                        throw new Error('print-sheet no está listo/visible');
                    }
                }
                await this.$nextTick();
                await this.waitForImages();
                if(document.fonts && document.fonts.ready){
                    try{ await document.fonts.ready }catch(_){}
                }
                await new Promise(r=>setTimeout(r,120));
            },
            async doPrintOnce(){
                if(this.isPrinting) return;
                this.isPrinting = true;
                try{
                    await this.ensurePrintableReady();
                    const sheet = document.querySelector('.print-sheet');
                    const w = window.open('', '_blank', 'width=900,height=700');
                    if(!w){ this.isPrinting=false; return; }
                    // Copiar estilos actuales (incluye Tailwind inyectado por Vite y estilos inline)
                    const styleNodes = Array.from(document.querySelectorAll('style,link[rel="stylesheet"]'));
                    const headFrag = styleNodes.map(node=>{
                        if(node.tagName.toLowerCase()==='style'){
                            return `<style>${node.textContent||''}</style>`;
                        }else{
                            const href = node.getAttribute('href');
                            if(href){ return `<link rel="stylesheet" href="${href}">`; }
                            return '';
                        }
                    }).join('\n');
                    // HTML a imprimir: clon literal de la hoja
                    const html = `
<!doctype html>
<html>
<head>
<meta charset="utf-8">
${headFrag}
<style>
@page{size:A4;margin:0}
html,body{-webkit-print-color-adjust:exact;print-color-adjust:exact;margin:0;padding:0;background:#fff}
.print-sheet{position:relative;width:210mm;height:297mm;margin:0 auto;transform:none}
</style>
</head>
<body>${sheet ? sheet.outerHTML : ''}</body>
</html>`;
                    w.document.open(); w.document.write(html); w.document.close();
                    // Esperar imágenes y fuentes en el popup
                    const waitReady = async ()=>{
                        const imgs = Array.from(w.document.images);
                        await Promise.all(imgs.map(img=>img.complete?Promise.resolve():new Promise(res=>{
                            img.addEventListener('load',res,{once:true});
                            img.addEventListener('error',res,{once:true});
                        })));
                        if(w.document.fonts && w.document.fonts.ready){
                            try{ await w.document.fonts.ready }catch(_){}
                        }
                    };
                    try{ await waitReady(); }catch(_){}
                    setTimeout(()=>{ try{ w.focus(); w.print(); } finally { setTimeout(()=>{ try{ w.close(); }catch(_){} }, 250); this.isPrinting=false; } }, 80);
                }catch(e){
                    this.isPrinting=false;
                    this.error = 'No se pudo preparar la impresión. Intenta de nuevo.';
                }
            },
            async waitForImages(){
                const sheet = document.querySelector('.print-sheet');
                if(!sheet) return;
                const imgs = Array.from(sheet.querySelectorAll('img'));
                await Promise.all(imgs.map(img=>{
                    if(img.complete) return Promise.resolve();
                    return new Promise(res=>{
                        img.addEventListener('load', res, {once:true});
                        img.addEventListener('error', res, {once:true});
                    });
                }));
            },
            startDrag(key, e){
                if(!this.editMode) return;
                if(this.resizing) return; 
                this.dragging = key;
                this.dragRef = this.$refs.sheet;
                this.dragStart = { x: e.clientX, y: e.clientY };
                this.orig = { x: this.layout[key].left, y: this.layout[key].top };
            },
            startResize(key, e){
                if(!this.editMode) return;
                this.resizing = true;
                this.resizeKey = key;
                this.resizeStart = { x: e.clientX, w: this.layout[key].w };
            },
            _moveHandler(ev){
                if(!this.dragging || !this.dragRef) return;
                ev.preventDefault();
                const dx = ev.clientX - this.dragStart.x;
                const dy = ev.clientY - this.dragStart.y;
                this.layout[this.dragging].left = Math.max(0, this.orig.x + dx);
                this.layout[this.dragging].top = Math.max(0, this.orig.y + dy);
            },
            _moveTouchHandler(tev){
                const t = tev.touches && tev.touches[0];
                if(!t || !this.dragging) return;
                this._moveHandler({ clientX:t.clientX, clientY:t.clientY, preventDefault: () => {} });
            },
            _resizeHandler(ev){
                if(!this.resizing || !this.resizeKey) return;
                ev.preventDefault();
                const dx = ev.clientX - this.resizeStart.x;
                const min = this.resizeKey==='logo' ? 200 : (this.resizeKey==='mes' ? 120 : 60);
                const max = 780; // límite de ancho hoja
                let w = this.resizeStart.w + dx;
                w = Math.max(min, Math.min(max, w));
                this.layout[this.resizeKey].w = w;
            },
            _resizeTouchHandler(tev){
                const t = tev.touches && tev.touches[0];
                if(!t || !this.resizing) return;
                this._resizeHandler({ clientX:t.clientX, preventDefault: () => {} });
            },
            _upHandler(){
                if(this.resizing){ this.resizing=false; this.resizeKey=null; this.saveLayout(); return; }
                this.dragging=null; this.dragRef=null; this.saveLayout(); this.layoutSaveDebounced();
            },
            recalcular(){
                if(this.ref && this.ref.id) return;
                if (this.manualEditEnabled) {
                    const v = Number(this.manualTotal) || 0;
                    this.totales.total = Math.max(0, Math.round(v * 100) / 100);
                    this.totales.letra = toWords(this.totales.total);
                    return;
                }
                const mensualidad = Number(this.datos.mensualidad)||0;
                const recargoSrv = Number(this.adeudo && this.adeudo.recargo ? this.adeudo.recargo : 0) || 0;
                const rec = this.recargoMonto();
                let total = 0;

                if (this.form.otro === 'cancelacion') {
                    total = Math.round(Math.max(0, Number(this.form.cancelacion_monto) || 0) * 100) / 100;
                } else if (this.form.otro === 'baja_temporal') {
                    this.totales.prepay_total = 0;
                    const adeudoPendiente = Number(this.adeudoCobro || (this.adeudo && this.adeudo.pendiente ? Number(this.adeudo.pendiente) : 0) || 0);
                    const adeudoBase = this.adeudo ? Math.max(0, adeudoPendiente - recargoSrv) : adeudoPendiente;
                    total = Math.round((adeudoBase + this.bajaTemporalImporte() + rec) * 100) / 100;
                } else if(this.form.prepay === 'si'){
                    const months = Number(this.form.prepay_months||6);
                    const pkg = mensualidad;
                    
                    // Para meses 1-5: sin descuento, solo multiplicar
                    if(months <= 5){
                        this.totales.prepay_total = Math.round((pkg * months) * 100) / 100;
                    }else{
                        // Para meses 6-12: mantener lógica actual de descuentos
                        const info = this.prepayConfig?.matrix?.[months];
                        const totals = info?.totals || {};
                        const expected = totals[String(pkg)] ?? totals[pkg];
                        if(expected !== undefined){
                            this.totales.prepay_total = Number(expected);
                        }else{
                            const percent = Number(info?.percent||0);
                            const base = mensualidad * months;
                            this.totales.prepay_total = Math.round((base * (1 - percent/100)) * 100) / 100;
                        }
                    }
                    // El adelanto cubre meses futuros y se suma a todo el adeudo pendiente.
                    const adeudoPendiente = Number(this.adeudoCobro || (this.adeudo && this.adeudo.pendiente ? Number(this.adeudo.pendiente) : 0) || 0);
                    const adeudoBase = this.adeudo ? Math.max(0, adeudoPendiente - recargoSrv) : adeudoPendiente;
                    total = Math.round(((this.reanudaBaja ? this.mensualidadReanudacion : adeudoBase) + this.totales.prepay_total + rec) * 100) / 100;
                } else if (this.reanudaBaja) {
                    total = Math.round((this.mensualidadReanudacion + rec) * 100) / 100;
                } else if (this.alCorriente) {
                    total = 0;
                } else {
                    if (this.adeudo && this.adeudo.pendiente > 0) {
                        const pendienteSrv = Number(this.adeudo.pendiente || 0);
                        const pendienteBase = Math.max(0, pendienteSrv - recargoSrv);
                        total = Math.round((pendienteBase + rec) * 100) / 100;
                    } else {
                        total = Math.round((mensualidad + rec) * 100) / 100;
                    }
                }

                this.totales.total = total;
                this.totales.letra = toWords(this.totales.total);
            },
            async inputChanged(manual = false){
                if(this.readOnlyMode) return;
                if(manual) this.recargoManual = true;
                // Solo resetear el folio si no existe uno (no después de emitir factura)
                if(!this.ref.numero) {
                    this.ref = { numero: null, id: null, created_at: null };
                }
                this.recalcular();
            },
            onPrepayChange(){
                if (this.form.prepay === 'si' && this.ref && this.ref.id) {
                    this.ref = { numero: null, id: null, created_at: null };
                }
                this.inputChanged(true);
            },
            validarOtro(e){
                const valor = e.target.value;
                this.otroError = '';

                // Si cambia a un tipo especial y ya hay un pago registrado, resetear ref para permitir un nuevo pago
                if ((valor === 'baja_temporal' || valor === 'cancelacion') && this.ref && this.ref.id) {
                    this.ref = { numero: null, id: null, created_at: null };
                }

                // Si selecciona baja temporal, verificar que no tenga adeudos
                if(valor === 'baja_temporal'){
                    this.form.prepay = 'no';
                    this.form.recargo = 'no';
                    if (!this.form.baja_temporal_months) this.form.baja_temporal_months = 1;
                } else {
                    this.form.baja_temporal_months = 1;
                }

                if (e.target.value !== 'cancelacion') this.form.cancelacion_equipo = 'no';
                else this.form.prepay = 'no';
                this.inputChanged();
            },
            reanudaBaja: false,
            mensualidadReanudacion: 0,
            async fetchAdeudo(){
                this.reanudaBaja = false;
                this.adeudo = null;
                this.alCorriente = false;
                this.descripcionManual = '';
                const numero = String(this.form.numero||'').trim();
                if(!numero) return;
                try{
                    const r = await fetch('{{ route('admin.pagos.deuda') }}?numero='+encodeURIComponent(numero), { headers:{'Accept':'application/json'} });
                    const j = await r.json();
                    if(r.ok && j?.ok){
                        this.reanudaBaja = !!j.puede_reanudar_baja;
                        this.mensualidadReanudacion = Number(j.mensualidad_reanudacion || 0);
                        const m = j.pendiente||0;
                        const meses = (j.meses_mostrados ?? j.meses_adeudo) || 0;
                        this.descripcionManual = j.descripcion_manual || '';
                        this.alCorriente = !!(j.cubierto_este_mes);
                        // Cliente nuevo con primer pago programado a un mes futuro
                        this.primerPagoPeriodo = j.primer_pago_periodo || '';
                        this.primerPagoMonto   = Number(j.primer_pago_monto || 0);
                        if(isFinite(m) && m>0){
                            this.adeudo = {
                                desde_periodo: j.desde_periodo_mostrado || j.desde_periodo,
                                desde_label: j.desde_mes_label || '',
                                meses: meses,
                                pendiente: Math.max(0, Number(m)||0),
                                recargo: Number(j.recargo||0),
                                pagado_parcial: Number(j.pagado_parcial||0),
                                lista_meses: j.lista_meses || []
                            };
                            if (!this.pagadoMesActual && !this.recargoManual) {
                                this.form.recargo = this.adeudo.recargo > 0 ? 'si' : 'no';
                            }
                        } else {
                            this.adeudo = { desde_periodo:j.desde_periodo_mostrado || j.desde_periodo, desde_label:j.desde_mes_label||'', meses:meses, pendiente:0, recargo:Number(j.recargo||0), pagado_parcial:0, lista_meses: j.lista_meses || [] };
                        }
                        if (this.alCorriente && !this.recargoManual) this.form.recargo = 'no';
                        if (this.ref && this.ref.id) {
                            this.saldoDespues = Number(this.adeudo?.pendiente || 0);
                        } else {
                            this.adeudoCobro = Number(this.adeudo?.pendiente || 0);
                            this.adeudoListaMeses = j.lista_meses || [];
                            this.saldoDespues = null;
                        }
                        this.recalcular();
                    }
                }catch(_){}
            },
            openDiscountModal(){
                this.discountModalOpen = true;
                this.discountAmount = 0;
            },
            applyDiscount(){
                const discount = Number(this.discountAmount) || 0;
                if (discount <= 0) {
                    this.discountModalOpen = false;
                    return;
                }
                
                // Aplicar el descuento al total
                this.totales.total = Math.max(0, this.totales.total - discount);
                this.totales.letra = toWords(this.totales.total);
                if (this.manualEditEnabled) {
                    this.manualTotal = this.totales.total;
                }
                
                // Guardar el descuento aplicado de forma persistente
                this.appliedDiscount = discount;
                
                // Cerrar el modal y resetear solo el campo temporal
                this.discountModalOpen = false;
                this.discountAmount = 0;
            },
            removeDiscount(){
                this.appliedDiscount = 0;
                this.recalcular();
            },
            refNumberPad(){
                const n = this.ref.numero;
                if(!n) return '';
                return String(n).padStart(8,'0');
            },
            async fetchPagoAnterior(){
                this.pagoAnteriorFecha = '';
                try{
                    let url = '{{ route('admin.pagos.prev') }}?numero='+encodeURIComponent(this.form.numero);
                    if (this.ref && this.ref.id) {
                        url += '&exclude_id=' + this.ref.id;
                    }
                    const r = await fetch(url, { headers:{'Accept':'application/json'} });
                    const j = await r.json();
                    if(r.ok && j?.ok){
                        this.form.pago_anterior = Number(j.data.monto)||0;
                        this.pagoAnteriorFecha = this.fechaLocal(j.data.fecha || j.data.created_at);
                        // Auto-recargo a partir del día 8 si NO hay pago de este mes
                        const now = new Date();
                        const day = now.getDate();
                        let paidThisMonth = false;
                        try {
                            // Usar el periodo de la factura (YYYY-MM) en lugar de la fecha de creación
                            if (j.data.periodo) {
                                const [year, month] = j.data.periodo.split('-').map(Number);
                                paidThisMonth = (year === now.getFullYear() && (month - 1) === now.getMonth());
                            } else {
                                // Fallback a fecha de creación si no hay periodo
                                const paidDate = j.data.created_at ? new Date(j.data.created_at) : (j.data.fecha ? new Date(j.data.fecha) : null);
                                if (paidDate) {
                                    paidThisMonth = (paidDate.getFullYear() === now.getFullYear() && paidDate.getMonth() === now.getMonth());
                                }
                            }
                        } catch(_) {}
                        this.pagadoMesActual = paidThisMonth;
                        this.pagarMesSiguiente = paidThisMonth;
                        if (!this.recargoManual) {
                            if (day >= 8 && !paidThisMonth) {
                                this.form.recargo = 'si';
                            } else if (day < 8) {
                                this.form.recargo = 'no';
                            }
                        }
                    }else{
                        this.form.pago_anterior = 0;
                        this.pagoAnteriorFecha = '';
                        this.pagadoMesActual = false;
                        this.pagarMesSiguiente = false;
                        // Si no hay pagos previos y estamos después del día 7, aplicar recargo
                        if (!this.recargoManual) {
                            const now = new Date();
                            if (now.getDate() >= 8) {
                                this.form.recargo = 'si';
                            } else {
                                this.form.recargo = 'no';
                            }
                        }
                    }
                }catch(_){
                    this.form.pago_anterior = 0;
                    this.pagoAnteriorFecha = '';
                    this.pagadoMesActual = false;
                    this.pagarMesSiguiente = false;
                    if (!this.recargoManual) {
                        const now = new Date();
                        if (now.getDate() >= 8) {
                            this.form.recargo = 'si';
                        } else {
                            this.form.recargo = 'no';
                        }
                    }
                }
                this.recalcular();
                await this.fetchAdeudo();
                await this.fetchPrepayStatus();
            },
            metodoValido(){
                const m = String(this.form.metodo || '').trim();
                if(!m){
                    this.metodoModalOpen = true;
                    return false;
                }
                return true;
            },
            openConfirm(type = 'receipt'){ 
                if(this.prepayActivo && this.form.otro !== 'baja_temporal' && !this.ref?.id){
                    this.error = 'Pago adelantado vigente. No se puede generar un nuevo pago.';
                    return;
                }
                if (this.manualEditEnabled) {
                    const reason = String(this.manualReason || '').trim();
                    const total = Number(this.manualTotal);
                    if (!reason) {
                        this.manualEditError = 'Especifica el motivo para habilitar la edición.';
                        return;
                    }
                    if (!isFinite(total) || total < 0) {
                        this.manualEditError = 'Total inválido.';
                        return;
                    }
                }
                this.printType = type;
                this.saveConfirmOpen = true;
            },
            toggleManualEdit(){
                if (this.readOnlyMode) return;
                this.manualEditError = '';
                this.manualEditEnabled = !this.manualEditEnabled;
                if (this.manualEditEnabled) {
                    this.manualTotal = Number(this.totales.total) || 0;
                    this.manualPreviousTotal = this.manualTotal;
                    // Pre-llenar motivo con texto de adeudos si el campo está vacío
                    if (!this.manualReason) {
                        const partes = [];
                        if (this.form.otro === 'cancelacion') partes.push('Cancelación de servicio');
                        if (this.form.otro === 'baja_temporal') {
                            const m = Number(this.form.baja_temporal_months || 1);
                            partes.push(`Baja temporal (${m} ${m === 1 ? 'mes' : 'meses'})`);
                        }
                        if (this.form.prepay === 'si') {
                            const m = Number(this.form.prepay_months || 0);
                            partes.push(`Pago adelantado (${m} ${m === 1 ? 'mes' : 'meses'})`);
                        }
                        // Solo si debe 2 meses o más (ver nota en otroLabel).
                        if (this.adeudoListaMeses && this.adeudoListaMeses.length > 0) {
                            const groups = {};
                            this.adeudoListaMeses.forEach(m => {
                                const p = String(m).split(' ');
                                if (p.length >= 2 && !isNaN(p[p.length - 1])) {
                                    const y = p.pop(); const name = p.join(' ');
                                    if (!groups[y]) groups[y] = [];
                                    groups[y].push(name);
                                } else {
                                    if (!groups['extra']) groups['extra'] = [];
                                    groups['extra'].push(m);
                                }
                            });
                            const fmt = [];
                            Object.keys(groups).forEach(y => {
                                fmt.push(y === 'extra' ? groups[y].join(', ') : groups[y].join(', ') + ' ' + y);
                            });
                            partes.push(`Adeudos: ${fmt.join(', ')}`);
                        }
                        if (partes.length > 0) this.manualReason = partes.join(' - ');
                    }
                } else {
                    this.manualReasonSaved = String(this.manualReason || '').trim();
                    this.manualReason = '';
                    this.recalcular();
                }
            },
            applyManualTotal(){
                if (!this.manualEditEnabled) return;
                const v = Number(this.manualTotal);
                if (!isFinite(v) || v < 0) {
                    this.manualEditError = 'Total inválido.';
                    return;
                }

                this.manualEditError = '';
                this.totales.total = Math.max(0, Math.round(v * 100) / 100);
                this.totales.letra = toWords(this.totales.total);
            },
            clearManualEdit(){
                this.manualEditEnabled = false;
                this.manualPreviousTotal = null;
                this.manualTotal = 0;
                this.manualReason = '';
                this.manualReasonSaved = '';
                this.manualEditError = '';
            },
            async confirmSaveYes(){
                if(this.isSaving) return;
                this.isSaving = true;
                try {
                    if (this.prepayActivo && this.form.otro !== 'baja_temporal' && !this.ref?.id) {
                        this.error = 'Pago adelantado vigente. No se puede generar un nuevo pago.';
                        return;
                    }
                    if (!this.ref || !this.ref.id) {
                        const ok = await this.emitirFactura();
                        if (!ok) {
                            this.showPrintFail(this.error);
                            return;
                        }
                    }

                    if (this.printType === 'ticket') {
                        await this.printThermal();
                    } else {
                        await this.doPrintOnce();
                    }

                    this.clearManualEdit();
                } catch(e) {
                    console.error(e);
                } finally {
                    this.isSaving = false;
                    this.saveConfirmOpen = false;
                }
            },
            showPrintFail(msg){
                this.printFailMsg = msg || 'No se pudo guardar el pago. Intenta de nuevo.';
                this.printFailOpen = true;
            },
            confirmSaveNo(){
                if(this.printTimerId){ clearTimeout(this.printTimerId); this.printTimerId=null; }
                this.saveConfirmOpen = false;
            },
            
            async reimprimir(id){
                try{
                    const r = await fetch('{{ route('admin.pagos.facturas.show', ['id'=>'__ID__']) }}'.replace('__ID__', id),{headers:{'Accept':'application/json'}});
                    const j = await r.json();
                    if(r.ok && j?.ok){
                        const d = j.data;
                        this.ref.numero = d.reference_number;
                        this.ref.id = d.id;
                        this.ref.created_at = d.created_at || null;
                        this.form.numero = d.numero_servicio || '';
                        const p = d.payload || {};
                        this.datos.nombre = p.nombre || '';
                        this.datos.mensualidad = Number(p.mensualidad)||0;
                                this.form.recargo = p.recargo || 'no';
                                this.form.pago_anterior = p.pago_anterior || 0;
                                this.pagoAnteriorFecha = p.pago_anterior_fecha || '';
                                this.form.metodo = p.metodo || '';
                                this.form.cobro = p.cobro || '';
                                this.form.otro = p.otro || 'no';
                                this.manualReasonSaved = String(p.manual_total_reason || '').trim();
                                this.form.baja_temporal_months = p.baja_temporal_months || 1;
                                this.form.cancelacion_motivo = p.cancelacion_motivo || '';
                                this.form.cancelacion_monto = Number(p.cancelacion_monto) || 0;
                                this.form.cancelacion_equipo = p.cancelacion_equipo === 'si' ? 'si' : 'no';
                                this.form.prepay = p.prepay || 'no';
                                this.form.prepay_months = p.prepay_months || null;
                                this.prepayNextMonth = p.prepay_next_month === true;
                                this.totales.prepay_total = Number(p.prepay_total)||0;
                                const adeudoPendiente = Number(p.adeudo_pendiente || 0);
                                this.descripcionManual = p.adeudo_descripcion || '';
                                this.adeudoListaMeses = p.lista_meses || [];
                                this.adeudo = adeudoPendiente > 0 ? { pendiente: adeudoPendiente, meses: 0, desde_label: p.adeudo_desde_label || this.descripcionManual, recargo: 0, pagado_parcial: 0, lista_meses: this.adeudoListaMeses } : null;
                                this.adeudoCobro = adeudoPendiente > 0 ? adeudoPendiente : 0;
                                this.saldoDespues = null;
                                this.appliedDiscount = Number(p.descuento || 0);
                                this.pagarMesSiguiente = !!(p.mes_siguiente);
                                this.periodoOverride = p.periodo_override || null;
                                this.totales.total = Number(d.total) || 0;
                        this.totales.letra = toWords(this.totales.total);
                        await this.doPrintOnce();
                    }
                }catch(_){}
            },
            async emitirFactura(){
                try{
                    if (this.ref && this.ref.id) return true;
                    if(this.prepayActivo && this.form.otro !== 'baja_temporal' && !this.ref?.id){ this.error = 'Pago adelantado vigente. No se puede generar un nuevo pago.'; return false; }
                    const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    const r = await fetch('{{ route('admin.pagos.facturas.store') }}', {
                        method:'POST',
                        headers:{
                            'Content-Type':'application/json',
                            'Accept':'application/json',
                            'X-CSRF-TOKEN': token
                        },
                        body: JSON.stringify({
                            numero_servicio: this.form.numero || null,
                            usuario_id: null,
                            total: (this.manualEditEnabled ? (Number(this.manualTotal) || 0) : (this.totales.total || 0)),
                            payload: {
                                nombre: this.datos.nombre,
                                mensualidad: this.datos.mensualidad,
                                recargo: this.form.recargo,
                                prepay: this.form.prepay,
                                prepay_months: this.form.prepay==='si'? this.form.prepay_months : null,
                                prepay_next_month: this.form.prepay==='si' ? this.prepayNextMonth : null,
                                prepay_total: this.form.prepay==='si'? this.totales.prepay_total : null,
                                adeudo_pendiente: Number(this.adeudoCobro || 0),
                                adeudo_desde_label: this.adeudo?.desde_label || '',
                                adeudo_descripcion: this.descripcionManual || '',
                                lista_meses: this.adeudo ? this.adeudo.lista_meses : [],
                                pago_anterior: this.form.pago_anterior,
                                pago_anterior_fecha: this.pagoAnteriorFecha,
                                metodo: this.form.metodo,
                                cobro: this.form.cobro,
                                otro: this.form.otro,
                                baja_temporal_months: this.form.otro==='baja_temporal' ? this.form.baja_temporal_months : null,
                                baja_temporal_total: this.form.otro==='baja_temporal' ? this.bajaTemporalImporte() : null,
                                cancelacion_motivo: this.form.otro==='cancelacion' ? (this.form.cancelacion_motivo || '') : null,
                                cancelacion_monto: this.form.otro==='cancelacion' ? (Number(this.form.cancelacion_monto) || 0) : null,
                                cancelacion_equipo: this.form.otro==='cancelacion' ? (this.form.cancelacion_equipo || 'no') : null,
                                manual_total_enabled: this.manualEditEnabled,
                                manual_total_previous: this.manualEditEnabled ? this.manualPreviousTotal : null,
                                manual_total_value: this.manualEditEnabled ? (Number(this.manualTotal) || 0) : null,
                                manual_total_reason: this.manualEditEnabled ? (String(this.manualReason || '').trim()) : null,
                                fecha: this.fecha(),
                                hora: this.hora(),
                                descuento: this.appliedDiscount || 0,
                                otro_label: this.otroLabel(),
                                mes_siguiente: this.pagarMesSiguiente,
                                periodo_override: this.periodoOverride || null
                            }
                        })
                    });
                    const j = await r.json();
                    if(r.ok && j?.ok){
                        this.ref.numero = j.referencia;
                        this.ref.id = j.id;
                        this.ref.created_at = new Date().toISOString();
                        await this.fetchPagoAnterior();
                        await this.fetchAdeudo();
                        await this.fetchPrepayStatus();

                        // Segunda verificación: confirmar con el servidor que la
                        // factura realmente quedó guardada antes de imprimir.
                        try{
                            const vr = await fetch('{{ route('admin.pagos.facturas.show', ['id'=>'__ID__']) }}'.replace('__ID__', j.id), { headers:{'Accept':'application/json'} });
                            const vj = await vr.json();
                            if(!vr.ok || !vj?.ok){
                                this.error = 'El pago no se pudo confirmar. No se imprimirá el ticket, intenta de nuevo.';
                                this.ref = { numero: null, id: null, created_at: null };
                                return false;
                            }
                        }catch(_){
                            this.error = 'No se pudo confirmar el pago. Intenta de nuevo.';
                            this.ref = { numero: null, id: null, created_at: null };
                            return false;
                        }

                        return true;
                    }else{
                        this.error = j?.message || 'No se pudo guardar el pago. Intenta de nuevo.';
                        return false;
                    }
                }catch(_){
                    this.error = 'No se pudo guardar el pago. Revisa tu conexión e intenta de nuevo.';
                    return false;
                }
            },
            async prepareAndPrint(){
                if (this.ref && this.ref.id) {
                    await this.doPrintOnce();
                    return;
                }
                try{
                    if(this.prepayActivo && this.form.otro !== 'baja_temporal' && !this.ref?.id){ this.error = 'Pago adelantado vigente. No se puede generar un nuevo pago.'; return; }
                    const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    const r = await fetch('{{ route('admin.pagos.facturas.store') }}', {
                        method:'POST',
                        headers:{
                            'Content-Type':'application/json',
                            'Accept':'application/json',
                            'X-CSRF-TOKEN': token
                        },
                        body: JSON.stringify({
                            numero_servicio: this.form.numero || null,
                            usuario_id: null,
                            total: (this.manualEditEnabled ? (Number(this.manualTotal) || 0) : (this.totales.total || 0)),
                            payload: {
                                nombre: this.datos.nombre,
                                mensualidad: this.datos.mensualidad,
                                recargo: this.form.recargo,
                                prepay: this.form.prepay,
                                prepay_months: this.form.prepay==='si'? this.form.prepay_months : null,
                                prepay_next_month: this.form.prepay==='si' ? this.prepayNextMonth : null,
                                prepay_total: this.form.prepay==='si'? this.totales.prepay_total : null,
                                adeudo_pendiente: Number(this.adeudoCobro || 0),
                                adeudo_desde_label: this.adeudo?.desde_label || '',
                                adeudo_descripcion: this.descripcionManual || '',
                                lista_meses: this.adeudo ? this.adeudo.lista_meses : [],
                                pago_anterior: this.form.pago_anterior,
                                pago_anterior_fecha: this.pagoAnteriorFecha,
                                metodo: this.form.metodo,
                                cobro: this.form.cobro,
                                otro: this.form.otro,
                                baja_temporal_months: this.form.otro==='baja_temporal' ? this.form.baja_temporal_months : null,
                                baja_temporal_total: this.form.otro==='baja_temporal' ? this.bajaTemporalImporte() : null,
                                cancelacion_motivo: this.form.otro==='cancelacion' ? (this.form.cancelacion_motivo || '') : null,
                                cancelacion_monto: this.form.otro==='cancelacion' ? (Number(this.form.cancelacion_monto) || 0) : null,
                                cancelacion_equipo: this.form.otro==='cancelacion' ? (this.form.cancelacion_equipo || 'no') : null,
                                manual_total_enabled: this.manualEditEnabled,
                                manual_total_previous: this.manualEditEnabled ? this.manualPreviousTotal : null,
                                manual_total_value: this.manualEditEnabled ? (Number(this.manualTotal) || 0) : null,
                                manual_total_reason: this.manualEditEnabled ? (String(this.manualReason || '').trim()) : null,
                                fecha: this.fecha(),
                                hora: this.hora(),
                                descuento: this.appliedDiscount || 0,
                                otro_label: this.otroLabel(),
                                mes_siguiente: this.pagarMesSiguiente,
                                periodo_override: this.periodoOverride || null
                            }
                        })
                    });
                    const j = await r.json();
                    if(r.ok && j?.ok){
                        this.ref.numero = j.referencia;
                        this.ref.id = j.id;
                        this.ref.created_at = new Date().toISOString();
                    }else{
                        this.error = j?.message || 'No se pudo guardar el pago. Intenta de nuevo.';
                        this.showPrintFail(this.error);
                        return;
                    }
                }catch(_){
                    this.error = 'No se pudo guardar el pago. Revisa tu conexión e intenta de nuevo.';
                    this.showPrintFail(this.error);
                    return;
                }
                await this.doPrintOnce();
            },
            async fetchPrepayStatus(){
                const numero = String(this.form.numero||'').trim();
                if(!numero){ this.prepayActivo=false; this.prepayHastaLabel=''; return; }
                try{
                    const r = await fetch('{{ route('admin.pagos.prepay.status') }}?numero='+encodeURIComponent(numero), { headers:{'Accept':'application/json'} });
                    const j = await r.json();
                    if(r.ok && j?.ok){
                        const d = j.data || {};
                        this.prepayActivo = !!d.activo;
                        this.prepayHastaLabel = d.hasta_label || '';
                    }else{
                        this.prepayActivo = false;
                        this.prepayHastaLabel = '';
                    }
                }catch(_){
                    this.prepayActivo = false;
                    this.prepayHastaLabel = '';
                }
            },
            async printThermal(){
                if(!this.ref || !this.ref.id){
                    const ok = await this.emitirFactura();
                    if(!ok){
                        this.showPrintFail(this.error);
                        return;
                    }
                }
                const w = window.open('', '_blank', 'width=400,height=700');
                if(!w) return;
                const logo = '{{ asset('images/logo.png') }}';
                const banner = '{{ asset('images/reportes.png') }}';
                const cuenta = '{{ asset('images/cuenta.png') }}';
                const nombre = this.datos.nombre || '—';
                const id = this.form.numero || '—';
                const mes = this.mesEnCursoCompleto();
                const otros = this.otroLabel();
                const equipoLine = (this.form.otro === 'cancelacion' && this.form.cancelacion_equipo === 'si') ? `<div class="line"><div class="l">Equipo</div><div>Se entregó equipo</div></div>` : '';
                const importe = this.moneda(this.bajaTemporalImporte());
                const recargoLine = this.form.recargo === 'si' ? `<div class="line"><div class="l">Recargo</div><div>SI</div></div>` : '';
                const totalNum = this.moneda(this.totales.total);
                const totalLetra = this.totales.letra || '';
                const metodo = this.form.metodo || '—';
                const cobro = this.form.cobro || '—';
                const fecha = this.fecha();
                const hora = this.hora();
                const folio = this.refNumberPad();
                const adeudoPeriodoLine = (this.adeudo && Number(this.adeudo.meses||0) > 0) ? `<div class="line"><div class="l">Período adeudo</div><div style="max-width:42mm">${this.adeudoPeriodoLabel() || '—'}</div></div>` : '';
                const prepayLine = this.form.prepay === 'si' ? `<div class="line"><div class="l">Pago adelantado</div><div>${this.moneda(this.totales.prepay_total || 0)}</div></div><div class="line"><div class="l">Meses adelantados</div><div>${this.form.prepay_months}</div></div><div class="line"><div class="l">Siguiente pago</div><div>${this.mesSiguientePago(this.form.prepay_months)}</div></div><div class="sep"></div>` : '';
                const discountLine = this.appliedDiscount > 0 ? `<div class="line"><div class="l">Descuento</div><div>${this.moneda(this.appliedDiscount)}</div></div>` : '';
                const html = `
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Recibo</title>
<style>
@page{ size:80mm auto; margin:0 }
html,body{ margin:0; padding:0 }
.ticket{ width:72mm; max-width:72mm; margin:0 auto; padding:6px 4px; font-family: Arial, sans-serif; font-size:12px; color:#111 }
.logo{ text-align:center; margin-bottom:6px }
.logo img{ max-width:70mm; height:auto }
.banner{ text-align:center; margin-top:8px }
.banner img{ max-width:70mm; height:auto }
.center{ text-align:center }
.title{ font-weight:700; font-size:14px; margin:6px 0 }
.line{ display:grid; grid-template-columns:auto 1fr; justify-content:space-between; gap:8px; margin:2px 0 }
.line .l{ font-weight:600; white-space:nowrap }
.line .l + div{ text-align:left !important; word-break:break-word; padding-left:4px }
.sep{ border-top:1px dotted #555; margin:6px 0 }
.folio{ font-weight:700; font-size:12px; margin-bottom:4px }
.footer{ font-size:10px; font-weight:600; color:#555; margin-top:6px; padding-top:6px; border-top:1px solid #999; text-align:center }
</style>
</head>
<body>
<div class="ticket">
  <div class="logo"><img src="${logo}" onerror="this.style.display='none'"></div>
  ${folio ? `<div class="folio">Folio: ${folio}</div>` : ''}
  <div class="title center">Recibo de pago</div>
  <div class="line"><div class="l">Estatus</div><div>PAGADO</div></div>
  <div class="line"><div class="l">ID</div><div>${id}</div></div>
  <div class="line"><div class="l">Nombre</div><div>${nombre}</div></div>
  <div class="line"><div class="l">Mes</div><div>${mes}</div></div>
  <div class="line"><div class="l">Otros</div><div>${otros}</div></div>
  ${equipoLine}
  <div class="line"><div class="l">Importe</div><div>${importe}</div></div>
  ${discountLine}
  ${recargoLine}
  <div class="sep"></div>
  ${adeudoPeriodoLine}
  ${prepayLine}
  <div class="line"><div class="l">Total (número)</div><div>${totalNum}</div></div>
  <div class="line"><div class="l">Total (letra)</div><div>${totalLetra}</div></div>
  <div class="sep"></div>
  <div class="line"><div class="l">Método de pago</div><div>${metodo}</div></div>
  <div class="line"><div class="l">Quién cobró</div><div>${cobro}</div></div>
  <div class="line"><div class="l">Fecha</div><div>${fecha}</div></div>
  <div class="line"><div class="l">Hora</div><div>${hora}</div></div>
  <div class="sep"></div>
  <div class="footer">
Horario de atención para pagos:
Lunes a viernes de 9:00 a.m. a 5:00 p.m.
Sábados y domingos de 9:00 a.m. a 3:00 p.m.
Le recordamos que los pagos deben realizarse del día 1 al 7 de cada mes. Posterior a esta fecha, se aplicará un cargo adicional de $50.00 por pago tardío
  </div>
  
  <div class="banner"><img src="${cuenta}" onerror="this.style.display='none'"></div>
  <div class="banner"><img src="${banner}" onerror="this.style.display='none'"></div>
</div>
<script>
(function(){
  function waitImages(){
    const imgs = Array.from(document.images);
    return Promise.all(imgs.map(img => img.complete ? Promise.resolve() : new Promise(res => {
      img.addEventListener('load', res, {once:true});
      img.addEventListener('error', res, {once:true});
    })));
  }
  (async function(){
    try{ await waitImages(); }catch(_){}
    setTimeout(function(){ try{ window.print(); } finally { setTimeout(function(){ window.close && window.close(); }, 300); } }, 50);
  })();
})();
<\/script>
</body>
</html>`;
                w.document.open();
                w.document.write(html);
                w.document.close();
            },
            async buscar(){
                this.prepayNextMonth = true;
                this.error='';
                if(!this.form.numero){ this.error='Ingresa el ID'; return }
                
                this.loadingClient = true;
                this.recargoManual = false;
                // Reset states for the new client search
                this.clearManualEdit();
                this.ref = { numero: null, id: null, created_at: null };
                this.adeudo = null;
                this.adeudoCobro = 0;
                this.adeudoListaMeses = [];
                this.saldoDespues = null;
                this.pagadoMesActual = false;
                this.alCorriente = false;
                this.descripcionManual = '';
                this.pagarMesSiguiente = false;
                this.periodoOverride = null;
                this.pagoAnteriorFecha = '';
                this.appliedDiscount = 0; // Resetear descuento aplicado
                this.datos = { nombre: '', mensualidad: 0 };
                this.form.recargo = getDefaultRecargo();
                this.form.pago_anterior = 0;
                this.form.metodo = 'Efectivo'; // al buscar un número de servicio se marca Efectivo
                this.form.prepay = 'no';
                this.form.otro = 'no';
                
                try{
                    const r = await fetch('{{ route('admin.pagos.lookup') }}?numero='+encodeURIComponent(this.form.numero));
                    const j = await r.json();
                    if(!j.ok){ this.error = j.message || 'No encontrado'; this.datos={nombre:'',mensualidad:0}; this.recalcular(); return }
                    this.datos.nombre = j.data.nombre_cliente || '';
                    

                    
                    // "Mensualidad de Internet" es SIEMPRE la tarifa del alta.
                    // El primer pago es un monto aparte que solo aplica a su mes;
                    // el servidor ya lo refleja en el total a cobrar.
                    const rawTarifa = j.data.tarifa ?? '';
                    const numTarifa = Number(String(rawTarifa).replace(/[^\d.]/g, '')) || 0;
                    const pkg = Number(String(j.data.paquete ?? '').replace(/[^\d]/g,'')) || 0;
                    this.datos.mensualidad = numTarifa || pkg || 0;
                    this.recalcular();
                    await this.fetchPagoAnterior();
                    await this.fetchPrepayStatus();
                }catch(e){
                    this.error='Error de conexión';
                } finally {
                    this.loadingClient = false;
                }
            },
        }
    }
    </script>
</x-app-layout>
