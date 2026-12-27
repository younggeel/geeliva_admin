@extends('layouts.app')
@section('content')
	<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{ trans('lang.maintenance_mode_settings')}}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{url('/dashboard')}}">{{trans('lang.dashboard')}}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.maintenance_mode_settings')}}</li>
            </ol>
        </div>
    </div>
        <div class="card-body">
      	  <div class="row vendor_payout_create">
            <div class="vendor_payout_create-inner">
              <fieldset>
                <legend>{{trans('lang.maintenance_mode_settings')}}</legend>             
                    <div class="form-check width-100">
                    <input type="checkbox" class="form-check-inline" id="isMaintenanceModeForCustomer">
                        <label class="col-5 control-label" for="isMaintenanceModeForCustomer">{{ trans('lang.enable_maintenance_mode_for_customer')}}</label>
                    </div>
                    <div class="form-check width-100">
                        <input type="checkbox" class="form-check-inline" id="isMaintenanceModeForDriver">
                        <label class="col-5 control-label"
                            for="isMaintenanceModeForDriver">{{ trans('lang.enable_maintenance_mode_for_driver')}}</label>
                    </div>
                    <div class="form-check width-100">
                        <input type="checkbox" class="form-check-inline" id="isMaintenanceModeForProvider">
                        <label class="col-5 control-label"
                            for="isMaintenanceModeForProvider">{{ trans('lang.enable_maintenance_mode_for_provider')}}</label>
                    </div>
                    <div class="form-check width-100">
                        <input type="checkbox" class="form-check-inline" id="isMaintenanceModeForVendor">
                        <label class="col-5 control-label"
                            for="isMaintenanceModeForVendor">{{ trans('lang.enable_maintenance_mode_for_vendor')}}</label>
                    </div>
                    <div class="form-check width-100">
                        <input type="checkbox" class="form-check-inline" id="isMaintenanceModeForWorker">
                        <label class="col-5 control-label"
                            for="isMaintenanceModeForWorker">{{ trans('lang.enable_maintenance_mode_for_worker')}}</label>
                    </div>
              </fieldset>
              {{-- Shown when customer maintenance is being turned off. --}}
              <fieldset id="mm_back" style="display:none;">
                <legend>Tell customers the app is back</legend>
                <div class="form-check width-100">
                    <input type="checkbox" class="form-check-inline" id="mm_notify" checked>
                    <label class="col-8 control-label" for="mm_notify">Send this notification to all customers when I save</label>
                </div>
                <div class="form-group width-100">
                    <label for="mm_title">Title</label>
                    <input type="text" class="form-control" id="mm_title" maxlength="60" value="Geeliva is back">
                </div>
                <div class="form-group width-100">
                    <label for="mm_body">Message</label>
                    <input type="text" class="form-control" id="mm_body" maxlength="180" value="The app is working again. Thank you for your patience!">
                </div>
              </fieldset>
            </div>
          </div>
          <div class="form-group col-12 text-center">
            <button type="button" class="btn btn-primary edit-setting-btn" ><i class="fa fa-save"></i> {{trans('lang.save')}}</button>
            <a href="{{url('/dashboard')}}" class="btn btn-default"><i class="fa fa-undo"></i>{{trans('lang.cancel')}}</a>
          </div>
        </div>
 @endsection
@section('scripts')
<script>
    var database = firebase.firestore();
    var ref = database.collection('settings').doc("maintenance_settings");
    var customerWasOn = false;

    // Customers are told the app is back only when it was in maintenance.
    function backToCustomers() {
        return customerWasOn && !$("#isMaintenanceModeForCustomer").is(":checked");
    }

    function tellCustomers() {
        var subject = $("#mm_title").val().trim(), message = $("#mm_body").val().trim();
        if (!backToCustomers() || !$("#mm_notify").is(":checked") || !subject || !message) return Promise.resolve();
        return $.ajax({
            method: 'POST',
            dataType: 'json',
            url: '{{ route('broadcastnotification') }}',
            data: { subject: subject, message: message, role: 'customer', _token: '{{ csrf_token() }}' },
        }).then(function(response) {
            if (!response.success) throw new Error(response.message);
            var id = database.collection("tmp").doc().id;
            return database.collection('notifications').doc(id).set({
                id: id, message: message, subject: subject, role: 'customer',
                createdAt: firebase.firestore.FieldValue.serverTimestamp()
            });
        });
    }
    $(document).ready(function(){
        jQuery("#data-table_processing").show();
        ref.get().then( async function(snapshots){
          var documentVerification = snapshots.data();
          if(documentVerification == undefined){
              database.collection('settings').doc('maintenance_settings').set({});
          }
          try{
                if(documentVerification.isMaintenanceModeForCustomer){
                    $("#isMaintenanceModeForCustomer").prop('checked',true);
                    customerWasOn = true;
                }
                if(documentVerification.isMaintenanceModeForDriver){
                    $("#isMaintenanceModeForDriver").prop('checked',true);
                }
                if(documentVerification.isMaintenanceModeForProvider){
                    $("#isMaintenanceModeForProvider").prop('checked',true);
                }
                if(documentVerification.isMaintenanceModeForVendor){
                    $("#isMaintenanceModeForVendor").prop('checked',true);
                }
                if(documentVerification.isMaintenanceModeForWorker){
                    $("#isMaintenanceModeForWorker").prop('checked',true);
                }
             
          }catch (error){
          }
          jQuery("#data-table_processing").hide();
        })
        $("#isMaintenanceModeForCustomer").on('change', function() { $("#mm_back").toggle(backToCustomers()); });
        $(".edit-setting-btn").click(function(){
        jQuery("#data-table_processing").show();
          var enableCust = $("#isMaintenanceModeForCustomer").is(":checked");
          var enableDriver = $("#isMaintenanceModeForDriver").is(":checked");
          var enableProvider = $("#isMaintenanceModeForProvider").is(":checked");
          var enableVendor = $("#isMaintenanceModeForVendor").is(":checked");
          var enableWorker = $("#isMaintenanceModeForWorker").is(":checked");
          database.collection('settings').doc("maintenance_settings").update({            
            'isMaintenanceModeForCustomer':enableCust,
            'isMaintenanceModeForDriver':enableDriver,
            'isMaintenanceModeForProvider':enableProvider,
            'isMaintenanceModeForVendor':enableVendor,
            'isMaintenanceModeForWorker':enableWorker,            
          }).then(tellCustomers).then(function() {
              window.location.href = '{{ url("settings/app/maintenance")}}';
          }).catch(function(error) {
              jQuery("#data-table_processing").hide();
              alert('Saved, but the notification was not sent: ' + ((error && (error.message || error.statusText)) || 'unknown error') + '. You can send it from Notifications > Send.');
              window.location.href = '{{ url("settings/app/maintenance")}}';
          });
        })
    })
</script>
@endsection
