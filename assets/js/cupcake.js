$(document).ready(function() {
	CupcakeReady();
});

function CupcakeReady() {
	$('.Cupcake-form').submit(function() {
		loadingModal();
		$(this).submit();
	});

	$('.btn-plano-venda').click(function() {
        if($(this).find('i').hasClass('icon-chevron-down')) {
        	$(this).find('i').removeClass('icon-chevron-down');
        	$(this).find('i').addClass('icon-chevron-up');
        	$('#tbody-'+$(this).attr('id')).fadeIn(500);
        } else {
        	$(this).find('i').removeClass('icon-chevron-up');
        	$(this).find('i').addClass('icon-chevron-down');
        	$('#tbody-'+$(this).attr('id')).fadeOut(500);
        }
    });

	$('.load-modal').click(function(){
		loadingModal();
	});

	$('.ajax-form').submit(function() {
		type = $(this).attr('method').toUpperCase();
		url = $(this).attr('action');
		data = $(this).serialize();

		$.ajax({
			type: type,
	  		url: url,
	  		data: data,
			success:function(data){
				if(data && data != 1) {
					data = data.split(';')
					if(data[0] == '1') {
						pop(data[1]);
					} else if(data[0] == '2') {
						parent.location.href = data[1];
					} else if(data[0] == "3") {
						parent.location.href = parent.location.href;
					} else if(data[0] == "4") {
						window.location.href = data[1];
					} else if (data[0] == "5") {
						window.location.href = window.location.href;
					} else if(data[0] == '6') {
						closeModal();
						CupcakeAlert(data[1]);
					}  else if(data[0] === '7') {
						$('#'+data[1]).html(data.join(';').replace(data[0]+';'+data[1]+';', ''));
					} else if(data[0] == '8') {
						closeModal();
						CupcakeAlert(data[1]);
						window.location.href = window.location.href;
					} else if(data[0] == '0') {
						closeModal();
						CupcakeAlert(data[1]);
						//window.location.href = window.location.href;
					}
						
					return false;
				}
			}
		});
		return false;
	});

	$('.ajax-link').click(function(){
		type = "GET",
		url = $(this).attr('href'),
		$.ajax({
			type: type,
			url: url,
			data: '',
			success:function(data){
				if(data && data != 1) {
					data = data.split(';')
					if(data[0] == '1') {
						pop(data[1]);
					} else if(data[0] == '2') {
						parent.location.href = data[1];
					} else if(data[0] == "3") {
						parent.location.href = parent.location.href;
					}else if(data[0] == "4") {
						window.location.href = data[1];
					} else if (data[0] == "5") {
						window.location.href = window.location.href;
					} else if(data[0] == '6') {
						closeModal();
						CupcakeAlert(data[1]);
					}  else if(data[0] === '7') {
						$('#'+data[1]).html(data.join(';').replace(data[0]+';'+data[1]+';', ''));
					} else if(data[0] == '8') {
						closeModal();
						CupcakeAlert(data[1]);
						window.location.href = window.location.href;
					} else if(data[0] == '0') {
						closeModal();
						CupcakeAlert(data[1]);
					}
					return false;
				}
			}
		});
		return false;
	});

	$('.Cupcake-nav').click(function() {
		loadingModal();
	});

	$("#compra-id").focus(function() {
		$(this).val('');
	});
	$(".numero-pedido-compra").mask("9?999999");

	$('#buscar-compra-topo').click(function() {
		$('#form-compra-topo').submit();
	});

	$('.btn-print').click(function() {
		imprime('1');
	});

	$('.btn-print-stiloa').click(function() {
		imprime('2');
	});

	$("#busca-codigo").mask("9?999999");
	$("#busca-cpf").mask("999.999.999-99");

	$(".fancybox").fancybox();
	$(".pop-forms").fancybox({
		fitToView	: true,
		width		: '100%',
		height		: '100%',
		autoSize	: false,
		closeClick	: false,
		openEffect	: 'none',
		closeEffect	: 'none',
		beforeClose : function() {
			$('#nav-form').submit();
		}
	});
	$(".pop-forms-no-reload").fancybox({
		fitToView	: true,
		width		: '100%',
		height		: '100%',
		autoSize	: false,
		closeClick	: false,
		openEffect	: 'none',
		closeEffect	: 'none',
	});
	$(".pop-peq").fancybox({
		fitToView	: true,
		width		: '75%',
		height		: '75%',
		autoSize	: false,
		closeClick	: false,
		openEffect	: 'none',
		closeEffect	: 'none',
		beforeClose : function() {
			window.location.href = window.location.href;
		}
	});
	$(".pop-mini").fancybox({
		fitToView	: true,
		width		: '50%',
		height		: '50%',
		autoSize	: false,
		closeClick	: false,
		openEffect	: 'none',
		closeEffect	: 'none',
		beforeClose : function() {
			$('#nav-form').submit();
		}
	});
	$(".pop-nav").click(function(e) {
		e.preventDefault();
		href = $(this).attr('href');
		pop(href);
	});
	$(".pop-peq-nav").click(function(e) {
		e.preventDefault();
		href = $(this).attr('href');
		popPeq(href);
	});

	$('.link-fake').click(function(e) {
		e.preventDefault();
		id = $(this).attr('data-rel');
		alert(id);
		$('#'+id).click();
	});

	$('.cupcake-pagination').click(function(e) {
		e.preventDefault();
		if(!$(this).hasClass('active')) {
			CupcakePaginate($(this).attr('data-rel'));
		}
	});

	$('.select-pagination').change(function(e) {
		CupcakePaginate($(this).val());
	});

	$('.cupcake-tab-navigation').click(function(e) {
		e.preventDefault();
		if(!$(this).hasClass('active')) {
			loadingModal();
			var theinput = $('<input>',{
				name: 'CupcakeTab',
				value: $(this).attr('href'),
				type: 'hidden'
			}).appendTo('#nav-form');
			resetPagination();
			$('#nav-form').submit();
		}
		closeModal();
	});

	if(!(typeof CupcakeTab === 'undefined')) {

		if(CupcakeTab != '') {
			$(".cupcake-tab-navigation").parent().removeClass("active");
			$(".cupcake-tab-pane").removeClass("active");
			$("a[href='"+CupcakeTab+"']").first().parent().addClass("active");
			$('#'+CupcakeTab.replace('#', '')).addClass("active");
		}
	}

	$('.float').keyup(function() {
		v = $(this).val().replace(/\D/g,"");//Remove tudo o que não é dígito
        v = v.replace(/(\d)(\d{8})$/,"$1.$2");//coloca o ponto dos milhões
        v = v.replace(/(\d)(\d{5})$/,"$1.$2");//coloca o ponto dos milhares
        v = v.replace(/(\d)(\d{2})$/,"$1,$2");//coloca a virgula antes dos 2 últimos dígitos

        $(this).val(v);
	});

	$('.nao-tem').click(function(e){
		e.preventDefault();
		showNotyError('Esta página ainda está em desenvolvmento :(<br/>Aguarde e confie...');
		return false;
	});

	$('.autofocus').focus(function(){
		$(this).select();
	});

}

function resetPagination() {
	$('<input>',{
		name: 'CupcakePage',
		value: '1',
		type: 'hidden'
	}).appendTo('#nav-form');
}

function CupcakePaginate(pagina) {
	loadingModal();
	var theinput = $('<input>',{
		name: 'CupcakePage',
		value: pagina,
		type: 'hidden'
	}).appendTo('#nav-form');
	$('#nav-form').submit();
	closeModal();
}

function telaCheia() {
	$('.hidden-tablet').hide();
	$('.main-menu-span').css('width','40px');
	$('.main-menu-span').removeClass('span2');
	$('.main-menu-span').addClass('span1');

	$('.main-content').removeClass('span10');
	$('.main-content').addClass('span11');
}

function CupcakeAlert(msg) {

	closeModal();
	$('#alertDefaultBody').html(msg);
	$('#alertDefault').modal('show');
	$('#dismiss-cupcake-alert').focus();
}

function pop(destino, janela) {
	var thelink = $('<a>',{
	    href: destino+'&pop=1&new=1'
	}).appendTo('body');
	$(thelink).attr('data-fancybox-type','iframe').addClass('pop-forms');
	$(thelink).click();
}
function popPeq(destino, janela) {
	var thelink = $('<a>',{
		href: destino+'&pop=1&new=1'
	}).appendTo('body');
	$(thelink).attr('data-fancybox-type','iframe').addClass('pop-peq');
	$(thelink).click();
}
function popMini(destino, janela) {
	var thelink = $('<a>',{
		href: destino+'&pop=1&new=1'
	}).appendTo('body');
	$(thelink).attr('data-fancybox-type','iframe').addClass('pop-mini');
	$(thelink).click();
}

function loadingModal() {
	$('.loading-modal').show();
    $("body").css("cursor", "wait");
}

function loadModal() {
	loadingModal();
}

function closeModal() {
	$('.loading-modal').fadeOut();
	$("body").css("cursor", "auto");
}

function imprime(grupo) {
	loadingModal();
	type = $('#nav-form').attr('method').toUpperCase();
	url = $('#nav-form').attr('action');

	$('<input>',{
		name: 'print',
		value: grupo,
		type: 'hidden'
	}).appendTo('#nav-form');
	data = $('#nav-form').serialize();

	$.ajax({
		type: type,
  		url: url,
  		data: data,
		success:function(data){
			originalContents = document.body.innerHTML;
			document.body.innerHTML = data;
			window.print();

			document.body.innerHTML = originalContents;
			$('<input>',{
				name: 'print',
				value: '',
				type: 'hidden'
			}).appendTo('#nav-form');
			CupcakeReady();
			closeModal();

		}
	});
}

function printDiv(divToPrint, url) 
{
	var divToPrint=document.getElementById(divToPrint);
	var newWin=window.open('','Print-Window');
	newWin.document.open();
	newWin.document.write('<html>'+
		'<link type="text/css" rel="stylesheet" href="'+url+'assets/css/bootstrap.min.css"/>'+
		'<link type="text/css" rel="stylesheet" href="'+url+'assets/charisma/css/bootstrap-spacelab.css"/>'+
		'<link type="text/css" rel="stylesheet" href="'+url+'assets/charisma/css/bootstrap-responsive.min.css"/>'+
		'<link type="text/css" rel="stylesheet" href="'+url+'assets/charisma/css/charisma-app.css"/>'+
		'<link type="text/css" rel="stylesheet" href="'+url+'assets/css/cupcake.css"/>'+
		'<style>@media print {a[href]:after {content: none !important;}}</style>'+
		'<body onload="window.print()">'+divToPrint.innerHTML+'</body>'+

		'</html>');
	newWin.document.close();

	setTimeout(function(){newWin.close();},10);
}

function showNotyError(msg) {
	$('.noty_error_msg').html(msg);
	$('.noty_error').slideDown();
	$('.noty_error').delay(4000).slideUp();
}

document.onkeydown = function(){
	switch (event.keyCode) {
		case 82 : //R button
			if (event.ctrlKey) {

				loadingModal();
				event.returnValue = false;
				event.keyCode = 0;
				$('#nav-form').submit();

                return false;
            }
		case 80 : //P button
			if (event.ctrlKey) {
				imprime('1');
				return false;
			}
		}
	}

function setCookie(c_name,value,exdays)
{
	var exdate=new Date();
	exdate.setDate(exdate.getDate() + exdays);
	var c_value=escape(value) + ((exdays==null) ? "" : ("; expires="+exdate.toUTCString()));
	document.cookie=c_name + "=" + c_value;
}

function getCookie(c_name)
{
	var i,x,y,ARRcookies=document.cookie.split(";");
	for (i=0;i<ARRcookies.length;i++) {
		x=ARRcookies[i].substr(0,ARRcookies[i].indexOf("="));
		y=ARRcookies[i].substr(ARRcookies[i].indexOf("=")+1);
		x=x.replace(/^\s+|\s+$/g,"");

		if (x==c_name) {
			return unescape(y);
		}
	}
}