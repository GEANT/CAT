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
 *          
 *          Converted for jQuery by Claude
 */

/* Height of the browser window */
function getWindowHeight() {
    return $(window).height();
}

/* Center an element in the browser window */
function centerElement(el) {
    var $el = $(el);
    var windowHeight = getWindowHeight();
    var contentHeight = $el.outerHeight();
    if (windowHeight > 0 && windowHeight - contentHeight > 0) {
        $el.parent().css("top", (windowHeight / 2 - contentHeight / 2) + "px");
    }
}

/* Display errors/warnings/infos in an overlay box.
 * onclick: optional FUNCTION, called after the box is closed. */
function createMsgbox(type, onclick) {
    var $body = $("body");
    if ($("#overlay").length === 0) {
        $("<div>", { id: "overlay" }).appendTo($body);
    } else {
        $("#msgbox").remove();
    }

    var isQR = (type === "qr");
    var $msgbox = $("<div>", { id: isQR ? "qrbox" : "msgbox" });
    var $div = $("<div>");
    var $msg = $("<div>");

    if (type === "err") {
        $msg.attr("id", "errorbox");
    } else if (type === "warn") {
        $msg.attr("id", "warnbox");
    } else if (type === "info") {
        $msg.addClass("graybox");
    } else if (isQR) {
        $msg.addClass("qrbox");
    }

    $("<img>", {
        src: "../resources/images/icons/button_cancel.png",
        alt: "cancel"
    }).on("click", function () {
        if (isQR) {
            removeQRbox();
        } else {
            removeMsgbox();
        }
        if (typeof onclick === "function") {
            onclick();
        }
    }).appendTo($msg);

    $msg.appendTo($div);
    $div.appendTo($msgbox);
    $msgbox.appendTo($body);
    return $msg;
}

function removeMsgbox(id) {
    id = id || 0;
    $("#overlay, #msgbox").remove();
    $("#spin").hide();
    if (id > 0) {
        $("#submintbutton_" + id).hide();      // (sic: spelling as in the original IDs)
        $("#token_confirm_" + id).css("display", "block");
    }
}

function removeQRbox() {
    $("#overlay, #qrbox").remove();
}

function overlay_resize() {
    var $inner = $("#msgbox").children().first().children().first();
    if ($inner.length) {
        centerElement($inner);
    }
}

$(window).on("resize", overlay_resize);

function popupRedirectWindow(form) {
    postXML(createWindow, form);
}

function popupStatsWindow(form) {
    postXML(createWindow, form);
}

function popupQRWindow(form) {
    postXML(createQRWindow, form);
}

function createWindow() {
    if (this.readyState === 4 && this.status === 200) {
        var $box = createMsgbox("info");
        $box.append($.parseHTML(this.responseText));
        centerElement($box);
    }
}

function createQRWindow() {
    if (this.readyState === 4 && this.status === 200) {
        var $box = createMsgbox("qr");
        $box.append($.parseHTML(this.responseText));
        centerElement($box);
    }
}