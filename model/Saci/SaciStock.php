<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework.
 *
 * PHP version 5.4.12
 *
 * @category  Model
 * @package   ClientApp
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */

class SaciStock
{

	/** Atributos vindo do Saci WebServer **/
	public $grade;
  	public $grade_valor_1;
	public $grade_valor_2;
	public $codigo_loja;
	public $codigo_barra_produto;
	public $qtty = 0;
	public $qtty_reservada = 0;
	public $preco;
	public $data_expira_promocao;
	public $preco_promocao;
	public $preco_atacado;
  	public $codigo_area = 1;

  	public function __construct($sku) {
  		$this->setSku($sku);
  	}

  	public function cloneStock(SaciStock $SaciStock) {
  		$this->grade = $SaciStock->grade;
	  	$this->grade_valor_1 = $SaciStock->grade_valor_1;
		$this->grade_valor_2 = $SaciStock->grade_valor_2;
		$this->codigo_loja = $SaciStock->codigo_loja;
		$this->codigo_barra_produto = $SaciStock->codigo_barra_produto;
		$this->qtty = $SaciStock->qtty;
		$this->qtty_reservada = $SaciStock->qtty_reservada;
		$this->preco = $SaciStock->preco;
		$this->data_expira_promocao = $SaciStock->data_expira_promocao;
		$this->preco_promocao = $SaciStock->preco_promocao;
		$this->preco_atacado = $SaciStock->preco_atacado;
	  	$this->codigo_area = $SaciStock->codigo_area;
  	}

  	public function setSku($sku) {
  		$this->sku = $sku;
  	}

	public function getCodeBar() {
		return (string) trim($this->codigo_barra_produto);
	}

	public function getSku() {
		return $this->getCodeBar();
	}

	public function getGrade() {
		$grade = (is_object($this->grade)) ? '      **' : $this->grade;
		return trim($grade);
	}

	public function getColor() {
		return str_replace('.', '', substr($this->getGrade(), 0, 6));
	}

	public function getSize() {
		return substr($this->getGrade(), 6);
	}

	public function getStoreCode() {
		return $this->codigo_loja;
	}

	public function getStock($area = 1) {
		return ($this->getArea() === $area) ? ($this->getQuantity() - $this->getReservedQuantity()) : 0;
	}

	public function getQuantity() {
		return ((int) $this->qtty > 0) ? ((int) $this->qtty / 1000) : 0;
	}

	public function getReservedQuantity() {
		return ((int) $this->qtty_reservada > 0) ? ((int) $this->qtty_reservada / 1000) : 0;
	}

	public function getArea() {
		return (int) $this->codigo_area;
	}

	public function addQuantity($quantity) {
		$this->qtty += ($quantity * 1000);
	}

	public function decreaseQuantity($quantity) {
		$quantity = ($this->qtty -= ($quantity * 1000));
		$this->qtty = ($quantity > 0) ? $quantity : 0;
	}

	public function addReservedQuantity($reservedQuantity) {
		$this->qtty_reservada += ($reservedQuantity * 1000);
	}

	public function setReservedQuantity($reservedQuantity) {
		$this->qtty_reservada = ($reservedQuantity * 1000);
	}

	public function setReserved($reservedQuantity) {
		$this->setReservedQuantity($reservedQuantity);
	}

	public function getPrice() {
		return ($this->preco / 100);
	}

	public function getPromotionPrice() {
		return ($this->preco_promocao / 100);
	}

	public function getWholesalePrice() {
		return ($this->preco_atacado / 100);
	}

	public function getLabel($quantity=false) {
		$quantity = ($quantity === false) ? $this->getQuantity() : $quantity;
		if($quantity === 0) {
			return 'default';
		} else if ($quantity === 1) {
			return 'warning';
		}
		return 'success';
	}

	public function getTrueColor() {
		$groups = [
			"amarelo" => [
				"abacaxi","acassia","amarel","amarelo","amarilis/castor","amazonas","aurora","aurora/rebu","banana","buzios","canario","caterpilar","croco","curry","curry/torrone","dourado","farol","gema","gengibre","giallo","gipsy","girassol","girassol/andiroba","girassol/carvalho","ipe","jujuba","lemon","macadamia","magnolia/torrone","mang(a","maracuja","melao","melon","milho","mostard","mouse","o)","pequi","polen","quindim","sail","selica","silica/velvet","soda","sol","solar","sole","sunny","sunshine","tamara/pessego","telaio","vanilla","vintage","yellow","zinconiamaracuja","milho","mouse"
			],
			"azul" => [
				"agua","azl","azul","az+ur+(a","e)","blue","camuflad","celeste","d?jeans","marin","oceano","piscina","royal","turque(s","z)a","marinho","marinh","amatista","3","003...","142","24513","51460","586","70232","80628","80726","81442","81466","81486","90018","944","absinto","acqua","alga","anil","aqua","aquatic","australia","azurita","azurro","baja","baltico","bariloche","bic","bic/camel","bic/caramelo","bic/esmeralda","bic/macae","bic/menta","bic/ouro","bleu","bluberry","bone/bic","brisa","carbono","carbono/ostra","cielo","eclipse","flores","galaxy","garmet","gavea","hawai","hortencia","imperial","imperial/ouro","indigo","indigo/cristal","klein","nautico","nautico/perola","navi","navi/caribe","navi/copacabana","navy","navy/amendoa","navy/branco","navy/caju","navy/caramelo","navy/cru","navy/cuoio","navy/dourado","navy/esmeralda","navy/light","navy/linho","navy/nautico","navy/palha","navy/tan","navy/white","nuvem","ocean","opalina","pacifico","piramide","pistache","sabre","safira","sailfish","sailfish/white","santorine","sky","agata","alexandrita","azul","baja","bautico/areia","ceu","cobalto","cobalto/avela","cobalto/dourado","cobalto/esmeralda","cobalto/freijo","cobalto/mel","cobalto/natural","cobalto/ouro","curacau","deep","denin","klein","klein/bamboo","mirtilo/rouge","sea","stonado","surf","turmalina","stonado"
			],
			"branco" => [
				"2","256","90115","agua","alabaster","amendoa/natural","andino","arraia","artico","ash","aveia/cooper","bc(a","o)","bianco","branc","branco","camel/bianco","camel/branco","chiesa","cr(i","y)stal","crim","crim;","cru","fibra","fibra/rato","frosty","gelo","gesso","holografico","ice","ilheus","incolor","iogurte","leite","linho","machiato","marfi","neblina","neve","nevoa","new","osso","palid","pancake/off","panna","panna/branco","panna/ouro","panna/sela","pearl","perola","porcel","talco","tapioca","telaio","transparent","wahite","white","ice","ilheus","militar/iogurte","neve","off","offwhite","offwhite/tan","offwhite/whisk","panna","peace","pearl","pearl/tanino","pearl/transparente","perola","snow","tapioca","white","white/pearl","white/skin","white/whisk"
			],
			"cinza" => [
				"aco","alabaster","aluminio","bbk","charcoal","chumo","cimento","cinza","cipria","citronele","cobra","crom","cza","ferro","fume","funghi","gr(a","e)y","grafit","granito","gris","kaky","marfi","metal","neblina","neutro","nevoa","pewter","picchio","piombo","polid","prat","silver","transparente"
			],
			"colorido" => [
				"africa","amaretto","anil/carmim","aquarela","caribe","carmim/dourado","cenoura/neve","colori","colorido","colorido/caramelo","colorido/rato","colorido/sella","concreto/camelo","confeti","coral","fi/bzp","flor(al","id)","furtacor","latte/esmeralda","livia","margarida","menta/caramelo","multi(co(lr))?","siciliano","sortid","taupe/rouge;","tropical","taupe/rouge","colorido","pavao","tropical"
			],
			"dourado" => [
				"90268","bronzo","cheery/ouro","citrus","citrus/ouro","dourad","gold","latone","mel/bege","moss","ouro","platin","specchio","tita","dourado","furta","latao"
			],
			"laranja" => [
				"acerola","andiroba","anguria","boracai","bronze","clay","cuio","eden","ferrugem","frutilla","ginger","gloss/torrone","laranja","malboro","marlboro","mexirica","mimosa","naranja","navajo","nectarina","newochre","ocre","orange","oxidad","palha/cenoura","papaia","pessego/carvalho","pessego/cenoura","pessego/champanhe","pessego/ouro","pessego/rouge","pitanga","pitanga/acerola","roma","seda/sertao","stileto","tangerina","tangerina/caramelo","tangerina/rose","tangerina/sella","valentino","west","mostarda","mostarda/onca"
			],
			"marrom" => [
				"52332","(ck)ah?(qu?k)i","abobora","acacia/jambo","acai/chocolate","acaju","aloe","alpino","amazon","amazon/amazonia","ambar","amendoa","amendoa/ambar","amendoa/amendoim","amendoa/avela","amendoa/branco","amendoa/camel","amendoa/caramelo","amendoa/cobalto","amendoa/coco","amendoa/dourado","amendoa/madeira","amendoa/onca","amendoa/ouro","amendoa/pessego","amendoa/sepia","amendoa/telha","amendoim/antique","antique/canela","arabica","aragosta","aragosta/terroso","arcobaleno","areia","argila","argila/dourado","argila/framboesa","astrid","bamboo","bambu","be(g","j)e","biscoito","biscoito/ouro","blond/panna","bordo","brown","brulee","brunea","cacau","cacau/acerola","cacau/champanhe","cacau/pessego","cacau/rolha","cacau/taupe","cacto/champanhe","cafe","caiena","caju","caju/branco","caju/ouro","caju/silica","camel","camel/amendoa","camel/bege","camel/castanho","camel/conhaque","camel/natural","camel/ouro","camel/perola","camel/pinhao","camel/rose","camel/whisky","camelia/whisky","camelo","camelo/natural","camuflad","canela","canela/ouro","canion","cannes","capuccino","capuccino/branco","capuccino/freijo","capuccino/fumo","capuccino/off","capuccino/ouro","capuccino/pepper","caramelo","caramelo/amendoa","caramelo/avela","caramelo/bamboo","caramelo/branco","caramelo/caribe","caramelo/colorido","caramelo/cristal","caramelo/dourado","caramelo/fibra","caramelo/grama","caramelo/ouro","caramelo/perola","caramelo/pessego","caramelo/rose","caramelo/torrone","caril","caril/ouro","carmel","carvalho","cassata","castanh","castor","cedro","cedro/champanhe","cedro/malicia","cedro/porcelana","cela","cenoura","chamois","champagne/camel","charuto","charuto/capuccino","charuto/freijo","chiesa/cassata","chocolate","chocolate/pinhao","cinamon","cioccolato","ciolla","citrico","citrino","cobre","cognac","cogumelo","cohiba","cohiba/ouro","colonia","conhaque","conhaque/capuccino","conhaque/ouro","cosmopolita","cravina/capuccino","cravina/freijo","cravina/yogurte","cravo","creme","croco","cuia","cuoio","cuoio/rosso","curry/tan","deserto","diaspro","drop","dunas","dust/madeira","ebony","elefante","enferrujad","eucalyptus","expresso","ferrugem","freijo","fumo","fumo/marroco","gergelim","grain","graviola","greggio","havana","ipanema","jack","jaspe","jenipapo","kalahary","kangaroo","kraft","leiva","leopardo","licor","linhaca","macarrom","madeira","madeira/caramelo","madeira/dourado","magnolia/freijo","mandorla","mandorla/pietra","mar+ro(m","n)","marom","marone","marrom","mascavo","matoni","matonne/mandorla","mel","merlot/jambo","moca","mocassino","mocca","mogno","mohogany","monge","mooca","moren","moro","mousse","mushroom","negresco","nero/canela","nero/caramelo","nescau","neutral","new","nocciola","nociolla","nozes","ocre","opale","ostra/saara","oxidad","palha/pessego","palha/rose","palma","pampa","peach","pele","peroba","pinha","pinhao","pinhao/citrico","pinhao/esmeralda","pinhao/marron","pinhao/sella","pinoti","piton","portare/canela","raiz","rato","rato/areia","rato/chita","rato/creme","rato/fibra","rato/madeira","rato/marrom","real/onca","rust","saara/abobora","saara/castor","sabbia/caffe","saddle","safari","safran","saibro","salinas","salvia","sandstone","sandy","sela","sela/bege","sela/marrom","sela/maui","sela/ouro","sella","sella/ouro","sella/papaya","sella/python","sepia","sepia;pessego","sepia/caju","sepia/cenoura","sepia/damasco","sepia/dijon","sepia/moss","sepia/ouro","sepia/pessego","sepia/signal","sepia/wood","sheel/gloss","siena","silica/velvet","stone","tambau","tan","tan/bege","tan/castor","tan/marrom","tan/natural","tan/ouro","tango/gold","tartufo","telha","telha/colorido","terra","terroso","terroso/nero","tigre","tigre/areia","tijolo","tijolo/ouro","tinto","toffe","topazio","topazio/dourado","torrone","torrone/coco","torrone/freijo","torrone/magnolia","tresse","trufa","truffle","tucano","urucum","velho","vinho","west","whisk","white","wood","wood/caju","wood/cooper","wood/copacabana","wood/moss","wood/natural","wood/onca","wood/palhaa","wood/rustico","wood/sepia","woodsmk","zebra/marrom","curacao","erva","fatale","garnet","gelo/menta","gesso","kaki/white","latao/sheel","olivo","onca","onca/tan","opala","panis/cereja","python","riviera","siena","talco","tambau","tan","tartufo","telha","terra","terroso","tigre","tijolo","toffe","topazio","torrone","torrone/iogurte","tresse","trigo/telha","trufa","truffle","tucano","urucum","vinho","whisk","wood","wood/cooper","wood/onca","wood/rubi","pompador"
			],
			"nude" => [
				"2","256","90079","90268","acerola","africa","aghata","alba","amarula","amber","amendoa","amendoa/ambar","amendoa/avela","amendoa/caramelo","amendoa/dourado","amendoa/madeira","amendoa/onca","amendoa/pessego","amendoim/antique","antique","antique/canela","antique/dourado","antique/linhaca","antique/ouro","antique/toffe","antonieta","aragon","aragosta","arroz/prada","aveia","aveia/cooper","aveia/dourado","aveia/palha","avela","avela/areia","avela/castor","avela/champanhe","avela/cobra","avela/cream","avela/fibra","avela/natural","avela/onca","avela/ouro","avela/pinhao","avela/tan","bahamas","bahamas/bege","bambu","bambu/natural","bambu/ouro","base","base/castanho","base/rose","baunilha","beje","beline","beline/carmim","bellini","bistro","blush","bone/cedro","bone/champanhe","branco","bronzo","brush","bzp/fi","cake","camel","camel/bege","camel/castanho","camel/natural","camelia/bamboo","camelia/cobalto","camelia/ouro","caril","caril/ouro","centeio","cha","champagne/natural","cheery/ouro","chesty","chloe","chloe/onca","ciervo/fendi","cinza","cipria","citronele","citrus","citrus/ouro","clay","clean","cobra","coco","coco/bege","coco/cobalto","coco/colorido","coco/creme","coco/freijo","coco/glos","coco/havana","coco/jambo","coco/linhaca","coco/marsala","coco/pancake","coco/pimenta","coco/skin","coco/torrone","coconut","coffe","coffee","cognac","cogumelo","cohiba","cohiba/ouro","colonia","colori","colorido","colorido/caramelo","colorido/rato","colorido/sella","concha","concreto","concreto/camelo","confeti","conhaque","conhaque/capuccino","conhaque/ouro","cosmopolita","cravina/capuccino","cravina/freijo","cravina/yogurte","cravo","cream","crema","crim","cuia","cuio","cuoio","cuoio/rosso","curry/tan","dalia","damasco","damasco/caqui","dandieira","desert","desert/natural","diamante/leopardo","diaspro","divino","dorato","duna","dust/madeira","ebony","eclat/fatale","elba","embuia","fendi","fendi/neutral","fendi/seda","fi/bzp","fibra","fibra/rato","fibra/rose","fiordellate/nero","fiordilatle","fiordilatle/nero","flam","gengibre/rafia","glace","glace/eclat","gloss/torrone","goat","guepardo/sella","honey","inga","ivory","juta","khaki","lago/natural","lagus","laranja","latone","latte/esmeralda","light/tan","linhaca","linho","livia","mac","macchiato","machiato","magnolia/freijo","maiorca","malva","maple","margarida","marmore","marrom","matoni","matonne/mandorla","matte/castanho","maui","mel","mel/bege","menta/caramelo","merlot/jambo","mica","mineral","moon","moss","mushroom","natur","natural","natural/abobora","natural/ambar","natural/bambo","natural/base","natural/bege","natural/beige","natural/camel","natural/canela","natural/carmel","natural/castor","natural/conhaque","natural/creme","natural/desert","natural/dourado","natural/gold","natural/graviola","natural/mel","natural/merlote","natural/ouro","natural/rose","natural/sela","natural/tan","natural/wood","naturalle","naturalle/guepardo","nature","naval/chiclete","ndeacq","nebraska/namibe","nero/canela","nero/caramelo","nero/natural","nero/neutro","nero/nudo","nero/terroso","neutra","neutral","neutro","neutro/nero","noce","noir","noir/eclat","noir/fatale","noir/framboise","noz","nude","nude","nudo","nudo/borgonha","nudo/ouro","nut","ocre","opale","osso","osso/castor","ostra","ostra/rouge","ostra/saara","oyster","palha","palha/areia","palha/cenoura","palha/pessego","palha/rose","palha/sepia","palma","pampa","papirus","peach","peach/khaki","pedra/tan","pele","peroba","pessego","pessego/carvalho","pessego/cenoura","pessego/champanhe","pessego/ouro","pessego/rouge","petala","petunia","pewter","picchio","pietra","pinha","pinhao","pinhao/citrico","pinhao/esmeralda","pinhao/marron","pinhao/sella","pinoti","piton","poa/creme","porcel","porcelana","portare/canela","powder","puca/cacau","pudim","quartzo","quartzo/pessego","quartzo/rose","rafano","rafia","rafia/castor","rafia/tostado","raiz","rato","rato/areia","rato/chita","rato/creme","rato/fibra","rato/madeira","rato/marrom","real/onca","renda","rivieraa","rolha","rolha/caramelo","rolha/coco","rolha/taupe","rose/amendoim","rosetto","rouge/caramelo","rouge/ostra","rust","rust/moss","saara","saara/abobora","saara/castor","sabbia/caffe","saddle","safari","safran","saibro","salinas","salvia","sand","sandstone","sandy","seda","seda/sertao","sela","sela/bege","sela/marrom","sela/maui","sela/ouro","sella","sella/ouro","sella/papaya","sella/python","sepia","sepia/caju","sepia/cenoura","sepia/damasco","sepia/dijon","sepia/moss","sepia/ouro","sepia/pessego","sepia/signal","sepia/wood","sepia;pessego","sheel","sheel/gloss","shell","siena","silica/velvet","sinnamon","skin","skin/rose","snow","specchio","stone","tam","tamara/pessego","tambau","tan","tan/bege","tan/castor","tan/marrom","tan/natural","tan/ouro","tango/gold","tanino","tartare","tartufo","taupe","taupe/camelo","taupe/coco","taupe/leopardo","taupe/platino","taupe/rolha","taupe/rouge","telaio","telha","telha/colorido","telha/creme","terra","terroso","terroso/nero","tigre","tigre/areia","tijolo","tijolo/ouro","tinto","tita","tmre","toast","toffe","topazio","topazio/dourado","torrone","torrone/coco","torrone/freijo","torrone/magnolia","toscana","tresse","trigo","trigo/bege","trigo/caramelo","trigo/natural","trigo/telha","trufa","truffle","tucano","urucum","vanguarda","vintage","waffle","west","whisk","wood","wood/caju","wood/cooper","wood/copacabana","wood/moss","wood/natural","wood/onca","wood/palha","wood/palhaa","wood/rustico","wood/sepia","woodsmk","zebra/bege","zebra/marrom","gelo","waffle","borgonia","caqui","cosmo","cru","cru/cinamom","cru/tan","crua","doce","equador","fiordellate","frosty","gelo/trigo","ice/cru","iogurte","iogurte/torrone","neve/off","palido","sheel","sheel/iogurte","shell","sinnamon","skin","stone","stone/off","tam","tan/red","tanino","tartare","taupe","taupe/tomate","taupe/white","tinto","tmre","toast","toasted","torrone/magnolia","toscana","trigo"
			],
			"preto" => [
				"1","4","7","14","90058","90229","90792","black","cafe","dark","equeste","fume","listra","merlone","moren","nero","night","noite","notte","oil","onix","petro","pret","preto","primavera","pt(a","o)","real","rolha/acacia","sapoti","vaqueta","woodsmk","zebra"
			],
			"prata" => [
				"boreal","champagne/ouro","champagne/pessego","champanhe","champanhe/bege","champanhe/dourado","champanhe/moscada","chumbo","cooper/champagne","diamante","diamante;","equestre/pewter","erva","furta","garnet","latao","latao/sheel","latone/sella","luna","magnolia","mesclado","moscada","original","prata","rolha/torrone","holografico","light","luna","magnolia","mesclado","moscada","original"
			],
			"verde" => [
				"abacate","agua","camuflad","green","jade","kiwi","lima","musgo","oceano","pera","verde","agave","azeitona/fendi","birillo","birilo/iogurte","esmeralda","folha","guarani","herbal","menta","militar","oliva","oliver"
			],
			"vermelho" => [
				"90062","almond","arancio","bandeira","batom","brick","bromelia","cabaret","campari","carmim","carmim/caramelo","carmim/jambo","carmim/pessego","carmin","carmine","carota","cerejinha","cherry","ciliegia","cravina","cravina/amendoa","cravina/campari","escarlate","ferrari","ferrari/bone","flama","flama/marrom","flame","flamingo","fragola","framboesa","framboesa/canela","framboesa/linho","framboesa/palha","framboise/noir","gloss","granada","grena","hibisco","hot","imbuia","iris","jambo","jambo/cacau","jambo/caramelo","jambo/onca","jambo/rafia","lollipop","maca","malicia/pewter","merlot","neon","pajucara","papaya","paprica","passione","pepper","pimenta","pimenta/creme","pimenta/ouro","rebu","rosso","rosso/cedro","rosso/chocolate","rouge","rouge/bege","rubelite","sangre","sangria","scarlet","scarlet/antique","scarlet/ouro","signal","sunset","vermelho","victorian","wine","zebra/rouge","bandieira","bandieira","bandiera","blood","cabernet","cabernet/tomate","cereja","cereja/tan","fire","onca/rubi","red","red/onca","red/transparente","red/white","rubi","rubino","tomate","tomate/acacia","tomate/rubi","transparente/red"
			],
			"rosa" => [
				"90059","almond/peach","azaleia","babaloo","begonia","camelia","cassis","chiclete","ciervo","ciervo/cordova","coral","dijon","dijon/copacabana","flora","fuc+s?h?ia","geranio","giglio","glow","goiaba","lavanda","lilas","magent","malaga","maldiva","marajo","maravilha","morang","orquidea","petal","petalo","pink","pnk","pomelo","rosa","rose","rose/areia","rose/base","rose/bege","rose/caramelo","rose/cobre","rose/coco","rose/dourado","rose/gold","rose/nature","rose/onca","rose/ouro","rose/platino","rose/rosinha","rubro","russian","salm","tulip","vanguarda","toasted/ciment"
			],
			"roxo" => [
				"acai","ameixa","ametista","amora","beterraba","bonina","bordo","cassis","fuc+h?ia","grape","lavanda","lilas","malbec","purple","purpur","rox","roxo","tulip","uva","uvita","violet","zirconia"
			],
			"vinho" => [
				"vinho","bord","marsala","berry","burgundy","claret","aba","pina","plum","vino","borgoh"
			]
		];

		foreach ($groups as $trueColor => $colors) {
			if (in_array(strtolower($this->getColor()), $colors) === true) {
				return $trueColor;
			}
		}
		return 'none';
	}
}
