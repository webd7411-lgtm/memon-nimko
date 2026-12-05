import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:intl/intl.dart';
import 'package:uuid/uuid.dart';
import '../services/api_service.dart';
import '../services/local_db.dart';
import '../services/sync_and_gps_service.dart';

class CreateOrderScreen extends StatefulWidget {
  final ApiService api;
  final SyncAndGpsService syncService;
  final int? preselectedShopId;

  const CreateOrderScreen({
    super.key,
    required this.api,
    required this.syncService,
    this.preselectedShopId,
  });

  @override
  State<CreateOrderScreen> createState() => _CreateOrderScreenState();
}

class _CreateOrderScreenState extends State<CreateOrderScreen> {
  List<Map<String, dynamic>> _shops = [];
  List<Map<String, dynamic>> _products = [];
  Map<String, dynamic>? _selectedShop;
  String _paymentType = 'cash';
  String _search = '';
  String _selectedCategory = 'All';
  final _notesCtrl = TextEditingController();

  // Key: "${productId}_${variantId ?? 0}" -> {product_id, product_name, variant_id, variant_name, qty, trade_offer, unit_price}
  final Map<String, Map<String, dynamic>> _cart = {};
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _loadLocal();
  }

  Future<void> _loadLocal() async {
    final shops = await LocalDb.getShops();
    final products = await LocalDb.getProducts();
    Map<String, dynamic>? pre;
    if (widget.preselectedShopId != null) {
      final matches = shops.where((s) => s['id'] == widget.preselectedShopId);
      pre = matches.isNotEmpty ? matches.first : null;
    } else if (shops.isNotEmpty) {
      pre = shops.first;
    }
    setState(() {
      _shops = shops;
      _products = products;
      _selectedShop = pre;
    });
  }

  List<String> get _categories {
    final cats = <String>{'All'};
    for (final p in _products) {
      final c = (p['category_name'] ?? 'General').toString();
      if (c.isNotEmpty) cats.add(c);
    }
    return cats.toList();
  }

  List<Map<String, dynamic>> get _filteredProducts {
    return _products.where((p) {
      final matchCat = _selectedCategory == 'All' || (p['category_name'] ?? 'General') == _selectedCategory;
      final name = (p['item_name'] ?? '').toString().toLowerCase();
      final code = (p['item_code'] ?? '').toString().toLowerCase();
      final q = _search.toLowerCase();
      return matchCat && (q.isEmpty || name.contains(q) || code.contains(q));
    }).toList();
  }

  double get _subtotal => _cart.values.fold(
      0, (sum, item) => sum + ((item['qty'] as double) * (item['unit_price'] as double)));

  double get _discount {
    final pct = (_selectedShop?['effective_discount'] as num?)?.toDouble() ?? 0.0;
    return (_subtotal * pct) / 100.0;
  }

  double get _grandTotal => (_subtotal - _discount).clamp(0, double.infinity);

  void _updateQty(Map<String, dynamic> product, dynamic variant, double price, double delta) {
    final key = '${product['id']}_${variant?['id'] ?? 0}';
    setState(() {
      final existing = _cart[key];
      final nextQty = ((existing?['qty'] as double?) ?? 0) + delta;
      if (nextQty <= 0) {
        _cart.remove(key);
      } else {
        _cart[key] = {
          'product_id': product['id'],
          'product_name': product['item_name'],
          'variant_id': variant?['id'],
          'variant_name': variant?['name'],
          'qty': nextQty,
          'trade_offer': (existing?['trade_offer'] as double?) ?? 0.0,
          'unit_price': price,
        };
      }
    });
  }

  void _openCartSheet() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
          padding: EdgeInsets.only(
            left: 20,
            right: 20,
            top: 16,
            bottom: MediaQuery.of(ctx).viewInsets.bottom + 20,
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(color: Colors.grey.shade300, borderRadius: BorderRadius.circular(4)),
                ),
              ),
              const SizedBox(height: 12),
              Text(
                'Order Summary (${_cart.length} items)',
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
              ),
              Text(
                '${_selectedShop?['shop_name'] ?? ''} • ${_paymentType.toUpperCase()}',
                style: TextStyle(color: Colors.grey.shade600, fontSize: 13),
              ),
              const Divider(height: 20),
              ConstrainedBox(
                constraints: const BoxConstraints(maxHeight: 260),
                child: ListView(
                  shrinkWrap: true,
                  children: _cart.entries.map((entry) {
                    final item = entry.value;
                    final lineTotal = (item['qty'] as double) * (item['unit_price'] as double);
                    return ListTile(
                      dense: true,
                      contentPadding: EdgeInsets.zero,
                      title: Text(
                        item['variant_name'] != null
                            ? '${item['product_name']} (${item['variant_name']})'
                            : item['product_name'],
                        style: const TextStyle(fontWeight: FontWeight.w600),
                      ),
                      subtitle: Text('Qty: ${item['qty']} × Rs ${item['unit_price']}  |  Free: ${item['trade_offer']}'),
                      trailing: Text('Rs ${lineTotal.toStringAsFixed(0)}',
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                    );
                  }).toList(),
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: _notesCtrl,
                decoration: InputDecoration(
                  labelText: 'Order Notes / Remarks (Optional)',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  isDense: true,
                ),
              ),
              const SizedBox(height: 12),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text('Subtotal: Rs ${_subtotal.toStringAsFixed(0)}'),
                  Text('Discount (${_selectedShop?['effective_discount'] ?? 0}%): Rs ${_discount.toStringAsFixed(0)}'),
                ],
              ),
              const SizedBox(height: 6),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Net Payable', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                  Text('Rs ${_grandTotal.toStringAsFixed(0)}',
                      style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold, color: Color(0xFF0F766E))),
                ],
              ),
              const SizedBox(height: 16),
              FilledButton.icon(
                style: FilledButton.styleFrom(
                  backgroundColor: const Color(0xFF0F766E),
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                ),
                onPressed: _saving
                    ? null
                    : () {
                        Navigator.pop(ctx);
                        _submitOrder();
                      },
                icon: const Icon(Icons.check_circle_outline),
                label: const Text('Confirm & Submit Booking', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _submitOrder() async {
    if (_selectedShop == null || _cart.isEmpty) return;

    setState(() => _saving = true);

    double? lat;
    double? lng;
    try {
      final pos = await Geolocator.getCurrentPosition(desiredAccuracy: LocationAccuracy.medium);
      lat = pos.latitude;
      lng = pos.longitude;
    } catch (_) {}

    final uuid = const Uuid().v4();
    final today = DateFormat('yyyy-MM-dd').format(DateTime.now());

    final payload = {
      'client_uuid': uuid,
      'distributor_customer_id': _selectedShop!['id'],
      'payment_type': _paymentType,
      'booking_date': today,
      'notes': _notesCtrl.text.trim(),
      'booking_lat': lat,
      'booking_lng': lng,
      'items': _cart.values
          .map((c) => {
                'product_id': c['product_id'],
                'variant_id': c['variant_id'],
                'qty': c['qty'],
                'trade_offer': c['trade_offer'],
                'unit_price': c['unit_price'],
              })
          .toList(),
    };

    try {
      if (await widget.syncService.isOnline()) {
        final res = await widget.api.createBooking(payload);
        if (res['success'] == true) {
          if (!mounted) return;
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('Order ${res['booking_no']} booked online!')),
          );
          Navigator.pop(context);
          return;
        }
      }
      throw Exception('Offline');
    } catch (_) {
      await LocalDb.queueBooking(
        clientUuid: uuid,
        customerId: _selectedShop!['id'] as int,
        shopName: _selectedShop!['shop_name'] ?? 'Shop',
        paymentType: _paymentType,
        bookingDate: today,
        grandTotal: _grandTotal,
        payload: payload,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Saved Offline! Will auto-sync when internet returns.')),
      );
      Navigator.pop(context);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final filtered = _filteredProducts;

    return Scaffold(
      backgroundColor: const Color(0xFFF1F5F9),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0F766E),
        foregroundColor: Colors.white,
        title: const Text('POS Order Booking', style: TextStyle(fontWeight: FontWeight.bold)),
        elevation: 0,
      ),
      body: Column(
        children: [
          // Top Shop & Payment Header
          Container(
            color: const Color(0xFF0F766E),
            padding: const EdgeInsets.fromLTRB(12, 4, 12, 14),
            child: Column(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: DropdownButtonHideUnderline(
                    child: DropdownButton<int>(
                      value: _selectedShop?['id'] as int?,
                      isExpanded: true,
                      hint: const Text('Select Registered Shop'),
                      items: _shops.map((s) {
                        return DropdownMenuItem<int>(
                          value: s['id'] as int,
                          child: Text(
                            '${s['shop_name']} (${s['area'] ?? '-'}) • ${s['effective_discount'] ?? 0}% Off',
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
                          ),
                        );
                      }).toList(),
                      onChanged: (id) {
                        setState(() {
                          _selectedShop = _shops.firstWhere((s) => s['id'] == id);
                        });
                      },
                    ),
                  ),
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        onChanged: (v) => setState(() => _search = v),
                        style: const TextStyle(fontSize: 13),
                        decoration: InputDecoration(
                          hintText: 'Search products...',
                          prefixIcon: const Icon(Icons.search, size: 18),
                          filled: true,
                          fillColor: Colors.white,
                          contentPadding: const EdgeInsets.symmetric(vertical: 0),
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12),
                            borderSide: BorderSide.none,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    SegmentedButton<String>(
                      style: ButtonStyle(
                        backgroundColor: WidgetStateProperty.resolveWith((states) =>
                            states.contains(WidgetState.selected) ? Colors.amber.shade300 : Colors.white),
                      ),
                      segments: const [
                        ButtonSegment(value: 'cash', label: Text('Cash', style: TextStyle(fontSize: 12))),
                        ButtonSegment(value: 'credit', label: Text('Credit', style: TextStyle(fontSize: 12))),
                      ],
                      selected: {_paymentType},
                      onSelectionChanged: (v) => setState(() => _paymentType = v.first),
                    ),
                  ],
                ),
              ],
            ),
          ),

          // Category Filter Chips
          SizedBox(
            height: 48,
            child: ListView.separated(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              scrollDirection: Axis.horizontal,
              itemCount: _categories.length,
              separatorBuilder: (_, __) => const SizedBox(width: 8),
              itemBuilder: (_, i) {
                final cat = _categories[i];
                final active = _selectedCategory == cat;
                return ChoiceChip(
                  label: Text(cat, style: TextStyle(fontSize: 12, color: active ? Colors.white : Colors.black87)),
                  selected: active,
                  selectedColor: const Color(0xFF0F766E),
                  backgroundColor: Colors.white,
                  onSelected: (_) => setState(() => _selectedCategory = cat),
                );
              },
            ),
          ),

          // POS Product Grid
          Expanded(
            child: filtered.isEmpty
                ? const Center(child: Text('No products found.'))
                : GridView.builder(
                    padding: const EdgeInsets.fromLTRB(12, 4, 12, 90),
                    gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                      crossAxisCount: 2,
                      mainAxisSpacing: 10,
                      crossAxisSpacing: 10,
                      childAspectRatio: 0.82,
                    ),
                    itemCount: filtered.length,
                    itemBuilder: (_, i) {
                      final p = filtered[i];
                      final variants = List<dynamic>.from(jsonDecode(p['variants_json'] ?? '[]'));
                      final activeVariant = variants.isNotEmpty ? variants.first : null;
                      final price = activeVariant != null
                          ? (activeVariant['price'] as num).toDouble()
                          : (p['price'] as num).toDouble();
                      final stock = activeVariant != null
                          ? (activeVariant['available_stock'] as num).toDouble()
                          : (p['available_stock'] as num).toDouble();
                      final key = '${p['id']}_${activeVariant?['id'] ?? 0}';
                      final qty = (_cart[key]?['qty'] as double?) ?? 0;

                      return Container(
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(
                            color: qty > 0 ? const Color(0xFF0F766E) : Colors.grey.shade200,
                            width: qty > 0 ? 1.8 : 1,
                          ),
                          boxShadow: [
                            BoxShadow(color: Colors.black.withOpacity(0.03), blurRadius: 8, offset: const Offset(0, 2)),
                          ],
                        ),
                        padding: const EdgeInsets.all(10),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                  decoration: BoxDecoration(
                                    color: Colors.teal.shade50,
                                    borderRadius: BorderRadius.circular(6),
                                  ),
                                  child: Text(
                                    p['category_name'] ?? 'Item',
                                    style: const TextStyle(fontSize: 10, color: Color(0xFF0F766E), fontWeight: FontWeight.w600),
                                  ),
                                ),
                                Text('Stk: ${stock.toStringAsFixed(0)}',
                                    style: TextStyle(fontSize: 10, color: stock > 0 ? Colors.green.shade700 : Colors.red)),
                              ],
                            ),
                            const SizedBox(height: 8),
                            Text(
                              p['item_name'] ?? '',
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                            ),
                            if (activeVariant != null)
                              Text(
                                activeVariant['name'] ?? '',
                                style: TextStyle(fontSize: 11, color: Colors.grey.shade600),
                              ),
                            const Spacer(),
                            Text(
                              'Rs ${price.toStringAsFixed(0)}',
                              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F766E)),
                            ),
                            const SizedBox(height: 8),
                            qty == 0
                                ? SizedBox(
                                    width: double.infinity,
                                    height: 34,
                                    child: FilledButton(
                                      style: FilledButton.styleFrom(
                                        backgroundColor: const Color(0xFF0F766E),
                                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                        padding: EdgeInsets.zero,
                                      ),
                                      onPressed: () => _updateQty(p, activeVariant, price, 1),
                                      child: const Text('+ Add', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                                    ),
                                  )
                                : Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      InkWell(
                                        onTap: () => _updateQty(p, activeVariant, price, -1),
                                        child: Container(
                                          width: 32,
                                          height: 32,
                                          decoration: BoxDecoration(
                                            color: Colors.red.shade50,
                                            borderRadius: BorderRadius.circular(8),
                                          ),
                                          child: const Icon(Icons.remove, size: 16, color: Colors.red),
                                        ),
                                      ),
                                      Text(qty.toStringAsFixed(0),
                                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
                                      InkWell(
                                        onTap: () => _updateQty(p, activeVariant, price, 1),
                                        child: Container(
                                          width: 32,
                                          height: 32,
                                          decoration: BoxDecoration(
                                            color: Colors.teal.shade50,
                                            borderRadius: BorderRadius.circular(8),
                                          ),
                                          child: const Icon(Icons.add, size: 16, color: Color(0xFF0F766E)),
                                        ),
                                      ),
                                    ],
                                  ),
                          ],
                        ),
                      );
                    },
                  ),
          ),
        ],
      ),
      bottomSheet: _cart.isEmpty
          ? null
          : Container(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
              decoration: BoxDecoration(
                color: Colors.white,
                boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.1), blurRadius: 12, offset: const Offset(0, -3))],
                borderRadius: const BorderRadius.vertical(top: Radius.circular(20)),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('${_cart.length} Products in Cart',
                            style: TextStyle(fontSize: 12, color: Colors.grey.shade600)),
                        Text('Net: Rs ${_grandTotal.toStringAsFixed(0)}',
                            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Color(0xFF0F766E))),
                      ],
                    ),
                  ),
                  FilledButton.icon(
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF0F766E),
                      padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 12),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    onPressed: _openCartSheet,
                    icon: const Icon(Icons.shopping_bag_outlined, size: 18),
                    label: const Text('Review & Book', style: TextStyle(fontWeight: FontWeight.bold)),
                  ),
                ],
              ),
            ),
    );
  }
}
