<div class="block-header">
    <h2>View Report Detail</h2>
    <small>06-MGT Report > 1. Disbursement over the Month</small>
</div>

<div class="row clearfix">
    <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
        <div class="card">
            <div class="body">
                
                <!-- Form Parameters -->
                <form id="reportParamForm" action="" method="GET" target="_blank">
                    
                    <!-- Row 1: Date & Branch -->
                    <div class="row clearfix">
                        <div class="col-xs-12 col-sm-6 col-md-3">
                            <div class="form-group">
                                <label for="fromDate">From Date :</label>
                                <div class="input-group date" id="fromDatePicker">
                                    <div class="form-line">
                                        <input type="text" class="form-control" id="fromDate" name="from_date" value="01-Jan-2026" placeholder="Select Date">
                                    </div>
                                    <span class="input-group-addon">
                                        <i class="material-icons">date_range</i>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-xs-12 col-sm-6 col-md-3">
                            <div class="form-group">
                                <label for="asDate">As Date :</label>
                                <div class="input-group date" id="asDatePicker">
                                    <div class="form-line">
                                        <input type="text" class="form-control" id="asDate" name="as_date" value="31-Dec-2026" placeholder="Select Date">
                                    </div>
                                    <span class="input-group-addon">
                                        <i class="material-icons">date_range</i>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="col-xs-12 col-sm-6 col-md-3">
                            <div class="form-group">
                                <label for="branch">BRANCH :</label>
                                <select class="form-control show-tick" id="branch" name="branch">
                                    <option value="all">All</option>
                                    <option value="pn">Phnom Penh</option>
                                    <option value="srv">Siem Reap</option>
                                    <option value="btb">Battambang</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-xs-12 col-sm-6 col-md-3">
                            <div class="form-group">
                                <label for="user">User BI :</label>
                                <select class="form-control show-tick" id="user" name="user">
                                    <option value="it3">it3</option>
                                    <option value="admin">admin</option>
                                    <option value="user1">user1</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Rate -->
                    <div class="row clearfix">
                        <div class="col-xs-12 col-sm-6 col-md-3">
                            <div class="form-group">
                                <label for="rate">Rate :</label>
                                <div class="form-line">
                                    <input type="number" class="form-control" id="rate" name="rate" value="4000">
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <!-- Row 3: Template Actions -->
                    <div class="row clearfix">
                        <div class="col-xs-12 col-sm-6 col-md-4">
                            <label>Template :</label>
                            <div class="input-group" style="display: flex; gap: 10px;">
                                <select class="form-control" id="templateType" name="template" style="width: 130px;">
                                    <option value="new">New Template</option>
                                    <option value="default">Default Template</option>
                                </select>
                                <select class="form-control" id="formatType" name="format" style="width: 130px;">
                                    <option value="html" selected>HTML</option>
                                    <option value="pdf">PDF</option>
                                    <option value="rtf">RTF</option>
                                    <option value="excel">Excel</option>
                                    <option value="excel2000">Excel2000</option>
                                    <option value="powerpoint">PowerPoint</option>
                                    <option value="mhtml">MHTML</option>
                                    <option value="csv">CSV</option>
                                    <option value="data">Data</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-xs-12 col-sm-6 col-md-8" style="padding-top: 22px;">
                            <button type="submit" class="btn btn-primary waves-effect" style="margin-right: 5px;">
                                <i class="material-icons" style="font-size: 16px; vertical-align: middle;">visibility</i> VIEW
                            </button>
                            
                            <button type="button" class="btn btn-default waves-effect" id="btnExport">
                                <i class="material-icons" style="font-size: 16px; vertical-align: middle;">file_download</i> EXPORT
                            </button>
                        </div>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>
