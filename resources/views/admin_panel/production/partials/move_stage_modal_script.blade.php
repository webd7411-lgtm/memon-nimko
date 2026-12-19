  let trPacketRowIdx = 0;

  function formatCleanNum(val) {
    const n = Number(val);
    if (!isFinite(n)) return '0';
    return Number(n.toFixed(3)).toLocaleString(undefined, { maximumFractionDigits: 3 });
  }

  function getPacketRowsData() {
    const rows = [];
    $('#trPacketRows tr').each(function() {
      const bags = parseInt($(this).find('.pkt-bags').val(), 10) || 0;
      const qty = parseFloat($(this).find('.pkt-qty').val()) || 0;
      if (bags > 0 && qty > 0) {
        rows.push({ bags, qty });
      }
    });
    return rows;
  }

  function addPacketRow(bags = 1, qty = '') {
    const idx = trPacketRowIdx++;
    const rowHtml = `
      <tr>
        <td>
          <input type="number" min="1" max="200" name="packet_breakdown[${idx}][bags]" class="form-control form-control-sm pkt-bags" value="${bags}" required>
        </td>
        <td>
          <input type="number" step="0.001" min="0.001" name="packet_breakdown[${idx}][qty]" class="form-control form-control-sm pkt-qty" value="${qty}" placeholder="Qty/bag" required>
        </td>
        <td class="fw-bold small pkt-row-sub">0</td>
        <td class="text-end">
          <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 btn-del-pkt-row">&times;</button>
        </td>
      </tr>
    `;
    $('#trPacketRows').append(rowHtml);
    updatePacketBreakdownState();
  }

  function updatePacketBreakdownState() {
    const targetQty = parseFloat($('#trQtyMoved').val()) || 0;
    const unitText = $('#trUnitLabel').text() || '';
    let totalBags = 0;
    let totalQty = 0;
    let hasAnyRow = $('#trPacketRows tr').length > 0;

    $('#trPacketRows tr').each(function() {
      const bags = parseInt($(this).find('.pkt-bags').val(), 10) || 0;
      const qty = parseFloat($(this).find('.pkt-qty').val()) || 0;
      const sub = Math.round(bags * qty * 1000) / 1000;
      $(this).find('.pkt-row-sub').text(formatCleanNum(sub) + (unitText ? ' ' + unitText : ''));
      if (bags > 0 && qty > 0) {
        totalBags += bags;
        totalQty += sub;
      }
    });

    totalQty = Math.round(totalQty * 1000) / 1000;
    const summaryEl = $('#trPacketSummary');

    if (!hasAnyRow) {
      summaryEl.removeClass('bg-success bg-danger').addClass('bg-secondary').text('No packet breakdown');
    } else if (totalBags > 200) {
      summaryEl.removeClass('bg-success bg-secondary').addClass('bg-danger')
        .text(`Too many stickers (${totalBags}/200 max)`);
    } else if (Math.abs(totalQty - Math.round(targetQty * 1000) / 1000) <= 0.01 && totalBags > 0) {
      summaryEl.removeClass('bg-danger bg-secondary').addClass('bg-success')
        .text(`${totalBags} Stickers = ${formatCleanNum(totalQty)} / ${formatCleanNum(targetQty)} ${unitText} ✓`);
    } else {
      summaryEl.removeClass('bg-success bg-secondary').addClass('bg-danger')
        .text(`${totalBags} Stickers = ${formatCleanNum(totalQty)} / ${formatCleanNum(targetQty)} ${unitText} (Mismatch)`);
    }

    updatePrintSlipHint();
    return { hasAnyRow, totalBags, totalQty, targetQty };
  }

  function updatePrintSlipHint() {
    const pktRows = getPacketRowsData();
    const qty = parseInt($('#trContainerQty').val(), 10) || 0;
    const containerText = $('#trContainerId option:selected').val()
      ? $('#trContainerId option:selected').text().split('(')[0].trim()
      : 'container';
    if (!$('#trPrintSlip').is(':checked')) {
      $('#trPrintSlipHint').text('Sticker will not auto-print (reprint anytime from table or timeline)');
    } else if (pktRows.length > 0) {
      const totalStickers = pktRows.reduce((acc, r) => acc + r.bags, 0);
      const parts = pktRows.map(r => `${r.bags}×${formatCleanNum(r.qty)}`).join(', ');
      $('#trPrintSlipHint').text(`Will print ${totalStickers} packet stickers (${parts})`);
    } else if (qty > 1) {
      $('#trPrintSlipHint').text(`Will print ${qty} stickers (1/${qty} to ${qty}/${qty}) for each ${containerText}`);
    } else {
      $('#trPrintSlipHint').text(`Will print 1 sticker to attach to ${containerText}`);
    }
  }

  function autoFillPacketsFromCtnCount() {
    const qtyMoved = parseFloat($('#trQtyMoved').val()) || 0;
    const rawCtn = parseInt($('#trContainerQty').val(), 10) || 1;
    const ctnCount = Math.max(1, Math.min(200, rawCtn));

    $('#trPacketRows').empty();

    if (qtyMoved <= 0) {
      addPacketRow(ctnCount, '');
      return;
    }

    const cleanMoved = Math.round(qtyMoved * 1000) / 1000;
    if (ctnCount <= 1) {
      addPacketRow(1, cleanMoved);
      return;
    }

    const base = Math.floor(cleanMoved / ctnCount);
    if (base < 1) {
      addPacketRow(1, cleanMoved);
      return;
    }

    const lastQty = Math.round((cleanMoved - base * (ctnCount - 1)) * 1000) / 1000;
    if (Math.abs(lastQty - base) < 0.0001) {
      addPacketRow(ctnCount, base);
    } else {
      addPacketRow(ctnCount - 1, base);
      addPacketRow(1, lastQty);
    }
  }

  $('#trContainerId, #trPrintSlip').on('input change', updatePrintSlipHint);
  $('#trContainerQty, #trQtyMoved').on('input change', autoFillPacketsFromCtnCount);
  $(document).on('input change', '.pkt-bags, .pkt-qty', updatePacketBreakdownState);

  $('#trAddPacketRowBtn').on('click', function() {
    const state = updatePacketBreakdownState();
    const rem = Math.round((state.targetQty - state.totalQty) * 1000) / 1000;
    addPacketRow(1, rem > 0 ? rem : '');
  });

  $(document).on('click', '.btn-del-pkt-row', function() {
    $(this).closest('tr').remove();
    updatePacketBreakdownState();
  });

  // Open Move Stage Modal
  $(document).on('click', '.btn-move-stage', function() {
    const btn = $(this);
    $('#trBatchId').val(btn.data('id'));
    $('#trBatchTitle').text(btn.data('batch'));
    $('#trProductTitle').text(btn.data('product'));
    $('#trWipLabel').text(btn.data('wip') + ' ' + btn.data('unit'));
    $('#trUnitLabel').text(btn.data('unit'));
    $('.tr-unit-text').text(btn.data('unit'));
    $('#trQtyMoved').val(btn.data('wip')).attr('max', btn.data('wip'));
    const nextStage = btn.data('next-stage');
    if (nextStage) $('#trToStage').val(nextStage);
    $('#trToStage').trigger('change');
    $('#trContainerId').val(btn.data('container-id') || '');
    $('#trContainerQty').val(btn.data('container-qty') || '');
    // Default: let backend free the machine when batch moves to another stage
    $('#trMachineId').val('');
    $('#trWarehouseId').val(btn.data('warehouse-id') || '');
    $('#trRemarks').val('');
    $('#trStageCost').val('');
    $('#trCostNotes').val('');
    autoFillPacketsFromCtnCount();
    new bootstrap.Modal(document.getElementById('transitionModal')).show();
  });

  $('#trToStage').on('change', function() {
    const val = $(this).val();
    const isFinal = $('#trToStage option:selected').data('final') == 1;
    if (isFinal) {
      $('#trWarehouseNotice').removeClass('d-none');
      $('#trCostType').val('packing');
    } else {
      $('#trWarehouseNotice').addClass('d-none');
      if (val === 'packing') $('#trCostType').val('packing');
      else if (val === 'finishing') $('#trCostType').val('finishing');
      else $('#trCostType').val('other');
    }
  });

  // Submit Transition
  $('#transitionForm').on('submit', function(e) {
    e.preventDefault();
    const pktState = updatePacketBreakdownState();
    if (pktState.hasAnyRow) {
      if (pktState.totalBags <= 0) {
        Swal.fire('Warning', 'Please fill valid Bags and Qty/Bag in Packet Breakdown or remove empty rows.', 'warning');
        return;
      }
      if (pktState.totalBags > 200) {
        Swal.fire('Warning', 'Maximum 200 packet stickers allowed per transfer.', 'warning');
        return;
      }
      if (Math.abs(pktState.totalQty - Math.round(pktState.targetQty * 1000) / 1000) > 0.01) {
        Swal.fire('Warning', `Packet breakdown total (${formatCleanNum(pktState.totalQty)}) must equal Quantity to Move (${formatCleanNum(pktState.targetQty)}).`, 'warning');
        return;
      }
    }

    const id = $('#trBatchId').val();
    const btn = $('#trSubmitBtn');
    const shouldPrint = $('#trPrintSlip').is(':checked');
    let printWin = shouldPrint ? window.open('about:blank', '_blank') : null;
    btn.prop('disabled', true);

    $.ajax({
      url: "{{ url('/production/batch-routing') }}/" + id + "/transition",
      type: "POST",
      data: $(this).serialize(),
      success: function(res) {
        if (res.success) {
          if (shouldPrint && res.slip_url) {
            if (printWin && !printWin.closed) {
              printWin.location.href = res.slip_url;
              Swal.fire({ icon: 'success', title: 'Updated', text: res.message, timer: 1600, showConfirmButton: false })
                .then(() => location.reload());
            } else {
              Swal.fire({
                icon: 'success',
                title: 'Updated',
                text: res.message,
                showCancelButton: true,
                confirmButtonText: 'Print Token Slip',
                cancelButtonText: 'Close'
              }).then((r) => {
                if (r.isConfirmed) window.open(res.slip_url, '_blank');
                location.reload();
              });
            }
          } else {
            if (printWin && !printWin.closed) printWin.close();
            Swal.fire({ icon: 'success', title: 'Updated', text: res.message, timer: 1600, showConfirmButton: false })
              .then(() => location.reload());
          }
        } else {
          if (printWin && !printWin.closed) printWin.close();
          Swal.fire('Warning', res.message, 'warning');
        }
      },
      error: function(xhr) {
        if (printWin && !printWin.closed) printWin.close();
        Swal.fire('Error', xhr.responseJSON?.message || 'Failed to update batch stage.', 'error');
      },
      complete: function() { btn.prop('disabled', false); }
    });
  });
