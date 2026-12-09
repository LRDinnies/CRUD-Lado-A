// Mensagem no console (F12) só para confirmar que o arquivo JS foi carregado
console.log("JS Rodando")

// Endereço base do backend. Todas as requisições vão para cá.
// O PHP roda na porta 8000 (php -S localhost:8000) e o site na 5500 (Live Server).
const API = "http://localhost:8000"

// Pega os elementos do HTML pelo id para poder ler e alterar eles no JS
const tabelaCorpo = document.getElementById("tabelaCorpo") // <tbody> onde as linhas são colocadas
const inptAlbum   = document.getElementById("inptAlbum")   // input do nome do álbum
const inptArtista = document.getElementById("inptArtista") // input do artista
const inptAno     = document.getElementById("inptAno")     // input do ano
const inptCapa    = document.getElementById("inptCapa")    // input do caminho/URL da capa
const btnEnviar   = document.getElementById("btnEnviar")   // botão que cadastra ou salva a edição
const btnCancelar = document.getElementById("btnCancelar") // botão que cancela a edição
const tituloForm  = document.getElementById("tituloForm")  // título em cima do formulário

// Guarda a lista de discos que veio no último GET.
// O botão "Atualizar" usa essa lista para achar os dados do disco sem fazer outro fetch.
let discos = []

// Controla o modo do formulário:
// null   -> o botão cadastra um disco novo (POST)
// número -> o botão atualiza o disco com esse id (PUT)
let idEditando = null


// ===================== READ (GET) =====================
// Busca no backend todos os discos ativos e manda desenhar a tabela.
// É chamada quando a página abre e depois de cada POST, PUT e DELETE.
function getData() {
    console.log("Pegando dados")

    // fetch sem "method" usa GET por padrão
    fetch(`${API}/get-discos.php`)
        // a resposta chega como texto; .json() converte para um array de objetos
        .then(response => response.json())
        // com os dados em mãos: guarda na variável e monta a tabela
        .then(data => {
            discos = data
            populate(data)
        })
}

// Recebe a lista de discos e transforma cada um em uma linha (<tr>) da tabela
function populate(data) {
    console.log("populando tabela")

    // Se não tem nenhum disco, mostra uma mensagem no lugar da tabela vazia
    if (data.length === 0) {
        tabelaCorpo.innerHTML = `<tr><td colspan="6" class="vazio">Nenhum disco na coleção ainda 🎵</td></tr>`
        return // para a função aqui
    }

    // map percorre a lista e devolve um texto HTML para cada disco.
    // O id do banco vai no data-id da linha, na 1ª coluna e no onclick dos botões:
    // é ele que diz qual disco o PUT e o DELETE vão alterar.
    // Se o disco não tiver capa, usa a imagem padrão sem-capa.png.
    let dadosMap = data.map(item => `
        <tr data-id="${item.id}">
            <td>${item.id}</td>
            <td><img class="capa" src="${item.capa || 'img/sem-capa.png'}" alt="Capa de ${item.album}"></td>
            <td class="album">${item.album}</td>
            <td>${item.artista}</td>
            <td>${item.ano}</td>
            <td class="acoes">
                <button class="btnAtualizar" onclick="preencherFormulario(${item.id})">Atualizar</button>
                <button class="btnExcluir"   onclick="deleteDisco(${item.id})">Excluir</button>
            </td>
        </tr>
    `).join("") // junta todas as linhas em um texto só (sem vírgulas entre elas)

    // Coloca todas as linhas dentro do <tbody>, substituindo o que tinha antes
    tabelaCorpo.innerHTML = dadosMap
}


// ===================== CREATE (POST) =====================
// Envia um disco novo para o backend cadastrar no banco
function postDisco(dados) {
    fetch(`${API}/inserir-disco.php`, {
        method: "POST",                                   // verbo HTTP de criação
        headers: { "Content-Type": "application/json" },  // avisa que o corpo é JSON
        body: JSON.stringify(dados)                       // transforma o objeto JS em texto JSON
    })
        .then(r => r.json())       // lê a resposta do PHP ({"sucesso": ...} ou {"erro": ...})
        .then(() => {
            limparFormulario()     // esvazia os inputs
            getData()              // busca a lista de novo para o disco novo aparecer
        })
}


// ===================== UPDATE (PUT) =====================
// Envia os dados alterados de um disco (incluindo o id) para o backend
function putDisco(dados) {
    fetch(`${API}/atualizar-disco.php`, {
        method: "PUT",                                    // verbo HTTP de atualização
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(dados)                       // leva o id + os novos valores
    })
        .then(r => r.json())
        .then(() => {
            limparFormulario()     // volta o formulário para o modo cadastro
            getData()              // busca a lista de novo para mostrar a alteração
        })
}


// ===================== DELETE (soft delete) =====================
// Pede para o backend "excluir" o disco com esse id
function deleteDisco(id) {
    // confirm abre uma caixa OK/Cancelar; se cancelar, o return para a função
    if (!confirm("Tem certeza que quer excluir esse disco?")) return

    fetch(`${API}/excluir-disco.php`, {
        method: "DELETE",                                 // verbo HTTP de exclusão
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id: id })                  // manda só o id do disco
    })
        .then(r => r.json())
        .then(() => getData())     // busca a lista de novo; o disco some porque ficou ativo = 0
}


// ===================== Botão do formulário =====================
// Roda toda vez que o botão "Adicionar disco" / "Salvar alteração" é clicado
btnEnviar.onclick = () => {
    // Monta um objeto com o que foi digitado. trim() tira espaços do começo e do fim.
    const dados = {
        album:   inptAlbum.value.trim(),
        artista: inptArtista.value.trim(),
        ano:     inptAno.value,
        capa:    inptCapa.value.trim()
    }

    // Validação: álbum, artista e ano são obrigatórios
    if (dados.album === "" || dados.artista === "" || dados.ano === "") {
        alert("Preencha pelo menos álbum, artista e ano!")
        return // não envia nada
    }

    // Decide qual verbo usar
    if (idEditando === null) {
        postDisco(dados)                      // nenhum disco em edição -> cadastra (POST)
    } else {
        dados.id = idEditando                 // tem disco em edição -> coloca o id nos dados
        putDisco(dados)                       // e atualiza (PUT)
    }
}

// Botão Cancelar: desiste da edição e volta o formulário ao normal
btnCancelar.onclick = () => limparFormulario()


// Chamada pelo botão "Atualizar" de cada linha.
// Sobe os dados do disco para os inputs e coloca o formulário em modo edição.
function preencherFormulario(id) {
    // find procura na lista o disco com esse id (== porque um pode ser texto e o outro número)
    const disco = discos.find(d => d.id == id)

    // Coloca os valores atuais do disco dentro dos inputs
    inptAlbum.value   = disco.album
    inptArtista.value = disco.artista
    inptAno.value     = disco.ano
    inptCapa.value    = disco.capa

    idEditando = id                                    // guarda qual disco está sendo editado
    tituloForm.textContent = `Editando disco #${id}`   // muda o título do formulário
    btnEnviar.textContent = "Salvar alteração"         // muda o texto do botão
    btnCancelar.classList.remove("escondido")          // mostra o botão Cancelar
    window.scrollTo({ top: 0, behavior: "smooth" })    // rola a página até o formulário
}

// Esvazia os inputs e volta o formulário para o modo cadastro
function limparFormulario() {
    inptAlbum.value = ""
    inptArtista.value = ""
    inptAno.value = ""
    inptCapa.value = ""

    idEditando = null                                  // sai do modo edição
    tituloForm.textContent = "Adicionar disco"         // título volta ao original
    btnEnviar.textContent = "Adicionar disco"          // botão volta ao original
    btnCancelar.classList.add("escondido")             // esconde o Cancelar
}


// Assim que a página carrega, busca os discos e monta a tabela
getData()
