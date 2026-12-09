/*
 * *****************************************************************************
 * Contributions to this work were made on behalf of the GÉANT project, a 
 * project that has received funding from the European Union’s Framework 
 * Programme 7 under Grant Agreements No. 238875 (GN3) and No. 605243 (GN3plus),
 * Horizon 2020 research and innovation programme under Grant Agreements No. 
 * 691567 (GN4-1) and No. 731122 (GN4-2).
 * On behalf of the aforementioned projects, GEANT Association is the sole owner
 * of the copyright in all material which was developed by a member of the GÉANT
 * project. GÉANT Vereniging (Association) is registered with the Chamber of 
 * Commerce in Amsterdam with registration number 40535155 and operates in the 
 * UK as a branch of GÉANT Vereniging.
 * 
 * Registered office: Hoekenrode 3, 1102BR Amsterdam, The Netherlands. 
 * UK branch address: City House, 126-130 Hills Road, Cambridge CB2 1PQ, UK
 *
 * License: see the web/copyright.inc.php file in the file structure or
 *          <base_url>/copyright.php after deploying the software
 */

/* various jquery scripts for the NRO admin page */

var max_inst_td_width;

function inst_td_width() {
    var max_inst_td_width = Math.max($('th.fed_subheader').map(function() {
        return $(this).width();
    }).get());
    $('th.fed_subheader').css("width", max_inst_td_width);
}

function row_filter(tbody) {
    var linked = tbody.find('[id^="unlinked_ck_"]').is(':checked');
    var broken_cert = tbody.find('[id^="brokencert_ck_"]').is(':checked');
    var wired_set = tbody.find('[id^="wiredset_ck_"]').is(':checked');
    var or_warn = tbody.find('[id^="or_ck_"]').is(':checked');
    var anon_warn = tbody.find('[id^="anon_ck_"]').is(':checked');
    var test_warn = tbody.find('[id^="test_ck_"]').is(':checked');
    var profile_warn = tbody.find('[id^="profile_ck_"]').is(':checked');
    var adminproblem = tbody.find('[id^="adminproblem_ck_"]').is(':checked');
    var msp_set = tbody.find('[id^="hostedsp_ck_"]').is(':checked');
    var input = tbody.find('[id^="qsearch_"]').val().toLowerCase();
    var tr_visible;
    var inp_found;
    var first_col = tbody.siblings(".fedheader").first();
    var counter = first_col.find("span.idp_count").first();
     tbody.children("tr.idp_tr").each(function() {
        tr_visible = true;
        if (linked && $(this).hasClass('linked')) {
            tr_visible = false;
        }
        if (tr_visible && broken_cert && $(this).hasClass('certok')) {
            tr_visible = false;
        }
        if (tr_visible && wired_set && $(this).hasClass('wiredunset')) {
            tr_visible = false;
        }        
        if (tr_visible && or_warn && $(this).hasClass('orok')) {
            tr_visible = false;
        }
        if (tr_visible && anon_warn && $(this).hasClass('anonok')) {
            tr_visible = false;
        }
        if (tr_visible && test_warn && $(this).hasClass('testok')) {
            tr_visible = false;
        } 
        if (tr_visible && adminproblem && $(this).hasClass('adminok')) {
            tr_visible = false;
        } 
        if (tr_visible && profile_warn && $(this).hasClass('profileok')) {
            tr_visible = false;
        }
        if (tr_visible && msp_set && $(this).hasClass('hostedspnone')) {
            tr_visible = false;
        }
        if (tr_visible && input !== '') {
            inp_found = $(this).find("span.inst_name:contains('"+input+"')").length;
            if (inp_found == 0) {
                tr_visible = false;
            }
        }
        if (tr_visible) {
            $(this).show();
        } else {
            $(this).hide();            
        }
    });
    counter.html(tbody.children("tr.idp_tr:visible").length);
  
}

function filter_action() {
    var this_tbody = $(this).parent().parent().parent();
    row_filter(this_tbody);
}

$(document).ready(function() {
    $("#show_user_id").on("click", function(){
            alert("TMW TBD");
    });
    
    $(document).on("click", "input[name='inst_link']", function(e) {
       $( "#apply_sync" ).prop( "disabled", false );
    });    

    $(document).on("change", "select[name='inst_link_other']", function() {
      $("#apply_sync").prop( "disabled", false );
      $("#radio-inst-other").prop("checked", true);
    });  

    
    // realm diagnostics
    $("#realmcheck").on('click', function() {
        event.preventDefault();
        document.location.href = '../diag/diag.php?admin=1&sp=1&realm=';
    });

    // this gets the maximum width of the Organisation column and then sets this to all
    // thanks to this the width does not change as we filter out some, possibly wide names
    var instTdWidth = 0;
    $("td.inst_td").each(function() {
        instTdWidth = Math.max(instTdWidth, $(this).width());
    });
    $("td.inst_td").width(instTdWidth);
    
    // show/hide download statistics part of the window
    $("button.stat-button").on('click', function() {
        var stat_downloads = $(this).siblings("table").find(".stat-downloads");
        if (stat_downloads.is(":visible")) {
            stat_downloads.hide();
            $(this).css('position', 'absolute');
            $(this).text(show_downloads);                
        } else {
            stat_downloads.show();
            $(this).css('position', 'static');
            $(this).text(hide_downloads);
        }
    });
    
    $("#show_nro_admins").on('click', function() {
        $("#nro_admins_box").show();
        $(this).hide();
    });
    $("#hide_nro_admins").on('click', function() {
        $("#nro_admins_box").hide();
        $("#show_nro_admins").show();
    });
    // handler for the text filter (must take into account possible filtering 
    // on linked status
    $('[id^="qsearch_"]').keyup(filter_action);

    // the linked filter checkbox handler
    $(":checkbox").on('click', filter_action);
    
    $("#fed_selection").on('change', function() {
        fed = $("#fed_selection option:selected").val();
        if (fed === "XX") {
            return;
        }
        $("#main_content").hide();
        $("#loading_gif").show();
        document.location.href = "overview_federation.php?fed_id="+fed;
    });
    

    
    $("img.cat-icon").tooltip();
    $("input.limiter").tooltip();
    $("#loading_gif").hide();
    $("tbody.fedlist").each(function() {
        row_filter($(this));
    });
    
    $('#inst_search').on('keyup', function(){
        var input = $(this).val().toLowerCase();
        console.log(input);
        $("#externams options").filter(function(index) {console.log($(this).val());});
    });

    inst_td_width();
    
    $('[title]').tooltip({
        content: function() {
            return $(this).attr('title'); // renders HTML as-is
        }
    });
    
    $(document).on( "change","#externals", function() {
        $("#existing_inst").prop('checked', true);
        console.log($(this).find('option:selected').attr('id').slice(7));
        $("#mailaddr").val($(this).find('option:selected').attr('id').slice(7));
    });

    $(document).on("keyup", "#name", function() {
        $("#new_inst").prop('checked', true);
    });
    
    $(document).on("click", "#close_new_inst", function(event) {
        event.preventDefault();
        removeMsgbox();
    });
    
});


    
