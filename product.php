<?php require_once 'php_action/db_connect.php'; ?>
<?php require_once 'includes/header.php';
if ((int) $_SESSION['userId'] !== 1) { http_response_code(403); exit('Administrator access required.'); } ?>

<div class="row">
  <div class="col-md-12">
    <ol class="breadcrumb">
      <li><a href="dashboard.php">Home</a></li>
      <li class="active">Product</li>
    </ol>
    <div class="panel panel-default">
      <div class="panel-heading"><div class="page-heading"><i class="glyphicon glyphicon-edit"></i> Manage Product</div></div>
      <div class="panel-body">
        <div class="remove-messages"></div>
        <div class="div-action pull-right" style="padding-bottom:20px;">
          <a class="btn btn-default button1" href="addProduct.php"><i class="glyphicon glyphicon-plus-sign"></i> Add Product</a>
        </div>
        <table class="table" id="manageProductTable">
          <thead><tr>
            <th style="width:10%;">Photo</th><th>Product Name</th><th>Barcode</th><th>Rate</th><th>Quantity</th><th>Brand</th><th>Category</th><th>Status</th><th style="width:15%;">Options</th>
          </tr></thead>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Edit product modal -->
<div class="modal fade" id="editProductModal" tabindex="-1" role="dialog" aria-labelledby="editProductTitle">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title" id="editProductTitle"><i class="fa fa-edit"></i> Edit Product</h4>
    </div>
    <div class="modal-body">
      <div class="div-loading"><i class="fa fa-spinner fa-pulse fa-3x fa-fw"></i><span class="sr-only">Loading...</span></div>
      <div class="div-result">
        <ul class="nav nav-tabs" role="tablist">
          <li role="presentation" class="active"><a href="#photo" aria-controls="photo" role="tab" data-toggle="tab">Photo</a></li>
          <li role="presentation"><a href="#productInfo" aria-controls="productInfo" role="tab" data-toggle="tab">Product Info</a></li>
        </ul>
        <div class="tab-content">
          <div role="tabpanel" class="tab-pane active" id="photo">
            <form action="php_action/editProductImage.php" method="POST" id="updateProductImageForm" class="form-horizontal" enctype="multipart/form-data">
              <br><div id="edit-productPhoto-messages"></div>
              <div class="form-group"><label class="col-sm-3 control-label">Product Image:</label><div class="col-sm-8"><img src="" id="getProductImage" class="thumbnail" style="width:250px;height:250px;" alt="Product image"></div></div>
              <div class="form-group"><label for="editProductImage" class="col-sm-3 control-label">Select Photo:</label><div class="col-sm-8"><div id="kv-avatar-errors-1" class="center-block" style="display:none;"></div><div class="kv-avatar center-block"><input type="file" class="form-control" id="editProductImage" name="editProductImage" accept=".jpg,.jpeg,.png,.gif" style="width:auto;"></div></div></div>
              <div class="modal-footer editProductPhotoFooter"><button type="button" class="btn btn-default" data-dismiss="modal"><i class="glyphicon glyphicon-remove-sign"></i> Close</button></div>
            </form>
          </div>
          <div role="tabpanel" class="tab-pane" id="productInfo">
            <form class="form-horizontal" id="editProductForm" action="php_action/editProduct.php" method="POST">
              <br><div id="edit-product-messages"></div>
              <div class="form-group"><label for="editProductName" class="col-sm-3 control-label">Product Name:</label><div class="col-sm-8"><input type="text" class="form-control" id="editProductName" name="editProductName" autocomplete="off"></div></div>
              <div class="form-group"><label for="editBarcode" class="col-sm-3 control-label">Barcode:</label><div class="col-sm-8"><input type="text" class="form-control" id="editBarcode" name="editBarcode" autocomplete="off"></div></div>
              <div class="form-group"><label for="editQuantity" class="col-sm-3 control-label">Quantity:</label><div class="col-sm-8"><input type="number" class="form-control" id="editQuantity" name="editQuantity" min="0" autocomplete="off"></div></div>
              <div class="form-group"><label for="editRate" class="col-sm-3 control-label">Rate:</label><div class="col-sm-8"><input type="number" class="form-control" id="editRate" name="editRate" min="0" step="any" autocomplete="off"></div></div>
              <div class="form-group"><label for="editBrandName" class="col-sm-3 control-label">Brand Name:</label><div class="col-sm-8"><select class="form-control" id="editBrandName" name="editBrandName"><option value="">~~SELECT~~</option><?php $result = $connect->query("SELECT brand_id, brand_name FROM brands WHERE brand_status = 1 AND brand_active = 1"); while ($row = $result->fetch_assoc()) { echo '<option value="'.htmlspecialchars($row['brand_id'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($row['brand_name'], ENT_QUOTES, 'UTF-8').'</option>'; } ?></select></div></div>
              <div class="form-group"><label for="editCategoryName" class="col-sm-3 control-label">Category Name:</label><div class="col-sm-8"><select class="form-control" id="editCategoryName" name="editCategoryName"><option value="">~~SELECT~~</option><?php $result = $connect->query("SELECT categories_id, categories_name FROM categories WHERE categories_status = 1 AND categories_active = 1"); while ($row = $result->fetch_assoc()) { echo '<option value="'.htmlspecialchars($row['categories_id'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($row['categories_name'], ENT_QUOTES, 'UTF-8').'</option>'; } ?></select></div></div>
              <div class="form-group"><label for="editProductStatus" class="col-sm-3 control-label">Status:</label><div class="col-sm-8"><select class="form-control" id="editProductStatus" name="editProductStatus"><option value="">~~SELECT~~</option><option value="1">Available</option><option value="2">Not Available</option></select></div></div>
              <div class="modal-footer editProductFooter"><button type="button" class="btn btn-default" data-dismiss="modal"><i class="glyphicon glyphicon-remove-sign"></i> Close</button><button type="submit" class="btn btn-success" id="editProductBtn" data-loading-text="Loading..."><i class="glyphicon glyphicon-ok-sign"></i> Save Changes</button></div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div></div>
</div>

<div class="modal fade" tabindex="-1" role="dialog" id="removeProductModal">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button><h4 class="modal-title"><i class="glyphicon glyphicon-trash"></i> Remove Product</h4></div>
    <div class="modal-body"><div class="removeProductMessages"></div><p>Do you really want to remove?</p></div>
    <div class="modal-footer removeProductFooter"><button type="button" class="btn btn-default" data-dismiss="modal"><i class="glyphicon glyphicon-remove-sign"></i> Close</button><button type="button" class="btn btn-primary" id="removeProductBtn" data-loading-text="Loading...">Save changes</button></div>
  </div></div>
</div>

<div class="modal fade" tabindex="-1" role="dialog" id="stockHistoryModal">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button><h4 class="modal-title"><i class="glyphicon glyphicon-time"></i> Stock Movement History</h4></div>
    <div class="modal-body"><div class="stockHistoryTableWrapper"><table class="table" id="stockHistoryTable"><thead><tr><th>User</th><th>Type</th><th>Qty Moved</th><th>Previous Qty</th><th>New Qty</th><th>Reason</th><th>Date</th></tr></thead><tbody><tr><td colspan="7" class="text-center">No movements recorded yet.</td></tr></tbody></table></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Close</button></div>
  </div></div>
</div>

<script src="custom/js/product.js"></script>
<?php require_once 'includes/footer.php'; ?>
