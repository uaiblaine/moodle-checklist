<?php
// This file is part of the Checklist plugin for Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Strings for component 'checklist', language 'pt_br'
 *
 * @package   mod_checklist
 * @copyright 2021 Davo Smith
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['addcomments'] = 'Adicionar comentários';
$string['additem'] = 'Adicionar';
$string['additemhere'] = 'Inserir um novo item depois deste';
$string['allowmodulelinks'] = 'Permitir links para módulos';
$string['anygrade'] = 'Qualquer';
$string['anygrouping'] = 'Qualquer agrupamento';
$string['autopopulate'] = 'Mostrar módulos do curso no checklist';
$string['autopopulate_help'] = 'Se o checklist lista sozinho as atividades e os recursos do curso.

* **Não**: o checklist tem apenas os itens que você adicionar.
* **Seção atual**: adiciona um item para cada atividade ou recurso da seção onde está o checklist.
* **Curso inteiro**: adiciona um item para cada atividade ou recurso das seções do curso, com um título para cada seção. A seção geral, no topo do curso, fica de fora.

**Quando usar cada uma**

* Você escreve a própria lista de tarefas: **Não**.
* O checklist acompanha um tópico ou uma semana: **Seção atual**.
* O checklist acompanha o estudante no curso todo: **Curso inteiro**.

**Exemplo**: com **Seção atual**, uma tarefa que você acrescentar depois a essa seção aparece no checklist na próxima vez que ele for aberto.

* Rótulos e o próprio checklist não são listados.
* A lista acompanha o curso: atividades renomeadas, movidas, ocultadas ou excluídas são atualizadas no checklist.
* Para deixar uma atividade de fora, oculte o item dela na página "Editar checklist".
* Para retirar os itens adicionados, escolha **Não**, salve e use "Remover itens de módulos do curso" na página "Editar checklist".';
$string['autoupdate'] = 'Marcar quando as atividades forem concluídas';
$string['autoupdate2'] = 'Marcar quando cursos ou atividades forem concluídos';
$string['autoupdate2_help'] = 'Se concluir uma atividade ou um curso marca o item correspondente no checklist.

* **Não**: nada é marcado automaticamente.
* **Sim, sem permitir alteração**: o item é marcado automaticamente e essa marca não pode ser mudada à mão.
* **Sim, permitindo alteração**: o item é marcado automaticamente e ainda pode ser marcado ou desmarcado à mão.

**Quando usar cada uma**

* Os estudantes marcam tudo por conta própria: **Não**.
* O checklist deve mostrar apenas o que foi realmente feito: **Sim, sem permitir alteração**.
* Parte do trabalho acontece fora do Moodle, ou você quer corrigir marcas: **Sim, permitindo alteração**.

**Exemplo**: com **Sim, sem permitir alteração**, um item vinculado ao curso "Segurança no trabalho" é marcado quando o estudante conclui esse curso, e o estudante não consegue marcá-lo antes disso.

* A marca feita é a do estudante. Com "Atualizações por" em "Somente professor", é a do professor.
* Quando a atividade tem acompanhamento de conclusão, o item segue essa conclusão. Nota de reprovação não conta. A marca do estudante é retirada se a conclusão for retirada; a do professor permanece.
* Sem acompanhamento de conclusão, uma ação na atividade marca o item, como ver um recurso, enviar uma tarefa ou uma tentativa de questionário, ou postar em um fórum.
* Os itens são ligados a atividades por "Mostrar módulos do curso no checklist".
* Um item vinculado a um curso é marcado quando esse curso é concluído, se o curso tiver acompanhamento de conclusão. A marca não é retirada automaticamente.';
$string['autoupdate_help'] = 'Se concluir uma atividade marca o item dela no checklist.

* **Não**: nada é marcado automaticamente.
* **Sim, sem permitir alteração**: o item é marcado automaticamente e essa marca não pode ser mudada à mão.
* **Sim, permitindo alteração**: o item é marcado automaticamente e ainda pode ser marcado ou desmarcado à mão.

**Quando usar cada uma**

* Os estudantes marcam tudo por conta própria: **Não**.
* O checklist deve mostrar apenas o que foi realmente feito: **Sim, sem permitir alteração**.
* Parte do trabalho acontece fora do Moodle, ou você quer corrigir marcas: **Sim, permitindo alteração**.

**Exemplo**: com **Sim, sem permitir alteração**, o item "Questionário 1" é marcado quando o estudante envia o questionário, e o estudante não consegue marcá-lo antes disso.

* A marca feita é a do estudante. Com "Atualizações por" em "Somente professor", é a do professor.
* Quando a atividade tem acompanhamento de conclusão, o item segue essa conclusão. Nota de reprovação não conta. A marca do estudante é retirada se a conclusão for retirada; a do professor permanece.
* Sem acompanhamento de conclusão, uma ação na atividade marca o item, como ver um recurso, enviar uma tarefa ou uma tentativa de questionário, ou postar em um fórum.
* Só os itens adicionados por "Mostrar módulos do curso no checklist" são ligados a atividades, por isso esta configuração fica desativada enquanto aquela estiver em "Não".';
$string['autoupdatenote'] = 'A marca atualizada automaticamente é a do "estudante". Em checklists "Somente professor" nenhuma atualização é mostrada';
$string['autoupdatewarning_both'] = 'Há itens nesta lista que serão atualizados automaticamente (conforme os estudantes concluem a atividade relacionada). Porém, como este é um checklist de "estudante e professor", as barras de progresso só mudam quando um professor confirma as marcas.';
$string['autoupdatewarning_student'] = 'Há itens nesta lista que serão atualizados automaticamente (conforme os estudantes concluem a atividade relacionada).';
$string['autoupdatewarning_teacher'] = 'Há itens nesta lista que serão atualizados automaticamente (conforme os estudantes concluem a atividade relacionada).';
$string['calendardescription'] = 'Este evento foi adicionado pelo checklist: {$a}';
$string['canceledititem'] = 'Cancelar';
$string['changetextcolour'] = 'Próxima cor do texto';
$string['checkeditemsdeleted'] = 'Itens marcados excluídos';
$string['checklist'] = 'checklist';
$string['checklist:addinstance'] = 'Adicionar um novo checklist';
$string['checklist:edit'] = 'Criar e editar checklists';
$string['checklist:emailoncomplete'] = 'Receber e-mails de conclusão';
$string['checklist:preview'] = 'Ver a prévia de um checklist';
$string['checklist:updatelocked'] = 'Atualizar marcas bloqueadas do checklist';
$string['checklist:updateother'] = 'Atualizar as marcas do checklist dos estudantes';
$string['checklist:updateown'] = 'Atualizar as próprias marcas no checklist';
$string['checklist:viewmenteereports'] = 'Ver o progresso dos orientandos (somente)';
$string['checklist:viewreports'] = 'Ver o progresso dos estudantes';
$string['checklistautoupdate'] = 'Permitir que checklists sejam atualizados automaticamente';
$string['checklistfor'] = 'Checklist de';
$string['checklistintro'] = 'Introdução';
$string['checklistsettings'] = 'Configurações';
$string['checks'] = 'Marcas';
$string['choosecourse'] = 'Escolha um curso';
$string['commentautosave'] = 'Salvo quando você sai deste campo';
$string['commentfrom'] = 'Comentário de {$a}';
$string['commenton'] = 'Comentário sobre {$a}';
$string['comments'] = 'Comentários';
$string['commentsaved'] = 'Comentário salvo';
$string['commentstudent'] = 'Comentário do aluno';
$string['commentteacher'] = 'Comentário do professor';
$string['commentyours'] = 'Seu comentário';
$string['completiondetail:items'] = 'Marcar itens: {$a}';
$string['completiondetail:percent'] = 'Marcar itens: {$a}%';
$string['completionpercent'] = 'Quantidade de itens que devem ser marcados:';
$string['completionpercentgroup'] = 'Exigir itens marcados';
$string['completionpercentgroup_help'] = 'O estudante só conclui esta atividade depois que itens suficientes do checklist forem marcados.

* **Percentual de itens**: o número é a parte dos itens que precisa ser marcada, de 1 a 100.
* **Itens**: o número é a quantidade de itens que precisa ser marcada.

**Quando usar cada uma**

* A lista pode crescer ou diminuir, como quando lista as atividades do curso: **Percentual de itens**.
* A lista é fixa e basta uma certa quantidade de tarefas: **Itens**.

**Exemplo**: com 80 e **Percentual de itens**, um checklist com 10 itens obrigatórios exige 8 marcados.

* Só os itens obrigatórios contam. Itens opcionais, títulos e itens ocultos não contam.
* Com "Atualizações por" em "Somente estudante", contam as marcas do estudante. Nos outros casos, contam apenas as marcas "Sim" do professor.
* Com **Itens**, um número maior que o total de itens obrigatórios nunca é alcançado.';
$string['configchecklistautoupdate'] = 'Antes de permitir isto é preciso fazer algumas alterações no código do núcleo do Moodle; veja os detalhes em mod/checklist/README.txt';
$string['confirmdeleteitem'] = 'Tem certeza de que deseja excluir permanentemente este item do checklist?';
$string['deleteitem'] = 'Excluir este item';
$string['duedatesoncalendar'] = 'Adicionar datas de entrega ao calendário';
$string['duelate'] = 'Atrasado · Venceu em {$a}';
$string['duelateshort'] = 'Atrasado · {$a}';
$string['dueon'] = 'Até {$a}';
$string['duesoon'] = 'Vence em breve · {$a}';
$string['duetoday'] = 'Vence hoje';
$string['edit'] = 'Editar checklist';
$string['editchecks'] = 'Editar marcas';
$string['editdatesstart'] = 'Editar datas';
$string['editdatesstop'] = 'Parar de editar datas';
$string['edititem'] = 'Editar este item';
$string['emailoncomplete'] = 'Enviar e-mail quando o checklist for concluído:';
$string['emailoncomplete_help'] = 'Quem recebe um e-mail quando um estudante conclui o checklist.

* **Não**: nenhum e-mail é enviado.
* **Somente estudante**: o estudante que concluiu.
* **Somente professor**: os professores com a capacidade "Receber e-mails de conclusão" neste checklist, por padrão professores e moderadores.
* **Estudante e professor**: os dois.

**Quando usar cada uma**

* Ninguém precisa agir quando um estudante termina: **Não**.
* O estudante deve receber uma confirmação: **Somente estudante**.
* Um professor tem um próximo passo, como emitir um documento: **Somente professor**.
* As duas situações acima: **Estudante e professor**.

**Exemplo**: com **Somente professor** em um curso com grupos separados, os professores do grupo do estudante são avisados quando ele marca o último item obrigatório.

* O checklist está concluído quando todos os itens obrigatórios estão marcados: pelo estudante, quando "Atualizações por" é "Somente estudante"; nos outros casos, com o "Sim" do professor.
* O percentual ou a quantidade definidos nas condições de conclusão da atividade não são usados aqui.';
$string['emailoncompletebody'] = '{$a->user} concluiu o checklist \'{$a->checklist}\' no curso \'{$a->coursename}\'
Veja o checklist aqui:';
$string['emailoncompletebodyown'] = 'Você concluiu o checklist \'{$a->checklist}\' no curso \'{$a->coursename}\'
Veja o checklist aqui:';
$string['emailoncompletesubject'] = '{$a->user} concluiu o checklist \'{$a->checklist}\'';
$string['emailoncompletesubjectown'] = 'Você concluiu o checklist \'{$a->checklist}\'';
$string['enterurl'] = 'Digite o URL...';
$string['errorchecklistitemnotvalid'] = 'O id do item do checklist não pertence a este módulo do curso!';
$string['eventchecklistcomplete'] = 'Checklist concluído';
$string['eventchecklistupdated'] = 'Checklist atualizado';
$string['eventeditpageviewed'] = 'Página de edição visualizada';
$string['eventreportviewed'] = 'Relatório visualizado';
$string['eventstudentchecksupdated'] = 'Marcas do estudante atualizadas';
$string['eventteacherchecksupdated'] = 'Marcas do professor atualizadas';
$string['export'] = 'Exportar itens';
$string['filterdone'] = 'Feitos';
$string['filterlabel'] = 'Itens a mostrar';
$string['filterleft'] = 'A fazer';
$string['forceupdate'] = 'Atualizar as marcas de todos os itens automáticos';
$string['gradetocomplete'] = 'Nota para concluir:';
$string['grouping'] = 'Visível para o agrupamento';
$string['guestsno'] = 'Você não tem permissão para ver este checklist';
$string['headingitem'] = 'Este item é um título e não terá caixa de marcação ao lado';
$string['import'] = 'Importar itens';
$string['importfile'] = 'Escolha o arquivo a importar';
$string['importfromcourse'] = 'Curso inteiro';
$string['importfromsection'] = 'Seção atual';
$string['indentitem'] = 'Aumentar o recuo do item';
$string['invalidaction'] = 'Ação inválida';
$string['itemauto'] = 'Marcado sozinho quando você conclui';
$string['itemautolocked'] = 'Marcado sozinho quando você conclui. Você não pode marcar à mão.';
$string['itemcomplete'] = 'Concluído';
$string['items'] = 'Itens do checklist';
$string['itemstype'] = 'Itens';
$string['linkcourses'] = 'Permitir vincular itens a cursos';
$string['linkcourses_desc'] = 'Quando ativado, os itens do checklist podem ser vinculados a cursos do Moodle e são marcados como concluídos quando o curso associado é concluído. Ativar esta opção pode afetar o desempenho ao editar itens de checklist em sites com muitos cursos.';
$string['linkto'] = 'Vincular a';
$string['linktocourse'] = 'Curso associado a este item';
$string['linktomodule'] = 'Atividade associada a este item';
$string['linktourl'] = 'Link associado a este item';
$string['lockteachermarks'] = 'Bloquear marcas do professor';
$string['lockteachermarks_help'] = 'Se um professor ainda pode mudar uma marca "Sim" depois de salvá-la.

* **Não**: os professores podem mudar qualquer marca a qualquer momento.
* **Sim**: uma marca "Sim" salva fica bloqueada. Só quem tem a capacidade "Atualizar marcas bloqueadas do checklist" pode mudá-la, por padrão professores com permissão de edição e gerentes.

**Quando usar cada uma**

* As marcas são revistas e corrigidas ao longo do curso: **Não**.
* O "Sim" é um aval, como o de uma habilidade prática observada pelo professor: **Sim**.

**Exemplo**: com **Sim**, um moderador que salva "Sim" em "Demonstra a higienização das mãos" não consegue voltar atrás.

* Esta configuração não tem efeito quando "Atualizações por" está em "Somente estudante".';
$string['lockteachermarkswarning'] = 'Atenção: depois de salvar estas marcas, você não poderá mais alterar nenhuma marca "Sim"';
$string['markconfirmed'] = 'Confirmado';
$string['markconfirmedby'] = 'Confirmado por {$a}';
$string['markergreen'] = 'Destacado em verde';
$string['markerorange'] = 'Destacado em laranja';
$string['markerpurple'] = 'Destacado em azul-petróleo';
$string['markerred'] = 'Destacado em vermelho';
$string['marknotconfirmed'] = 'Não confirmado';
$string['marknotconfirmedby'] = 'Não confirmado por {$a}';
$string['markoptional'] = 'Opcional';
$string['markpending'] = 'Ainda sem marca';
$string['markwaiting'] = 'Aguardando o professor';
$string['missinguser'] = 'O usuário não existe';
$string['modulename'] = 'Checklist';
$string['modulename_help'] = '###### Principais recursos
- Crie checklists, listas de afazeres ou de tarefas para os estudantes
- Acompanhe o progresso dos estudantes conforme eles marcam os itens
- Recue itens e indique que são opcionais
- Os estudantes podem adicionar itens e anotações particulares ao checklist
- Mostre o progresso em uma barra e envie a nota para o livro de notas

###### Formas de usar
- Organize as tarefas do curso e acompanhe a conclusão
- Ajude os estudantes a lidar com trabalhos e prazos
- Acrescente tarefas opcionais para pontuação extra ou aprofundamento
- Importe as atividades do curso e marque-as automaticamente quando concluídas
- Use comentários e anotações para dar um retorno personalizado
';
$string['modulename_link'] = 'mod/checklist/view';
$string['modulename_summary'] = 'Uma atividade de checklist, ou lista de tarefas, para os estudantes cumprirem';
$string['modulenameplural'] = 'Checklists';
$string['moveitemdown'] = 'Mover item para baixo';
$string['moveitemup'] = 'Mover item para cima';
$string['nextitem'] = 'Próximo';
$string['noitems'] = 'Nenhum item no checklist';
$string['onlyenrolled'] = 'Somente usuários ativos';
$string['onlyenrolleddesc'] = 'Quando marcado, os checklists mostram apenas usuários com inscrição ativa (desmarque para voltar ao comportamento antigo)';
$string['openitem'] = 'Abrir';
$string['openlinkinnewwindow'] = 'Abrir em nova janela?';
$string['optionalhide'] = 'Ocultar itens opcionais';
$string['optionalitem'] = 'Este item é opcional';
$string['optionalshow'] = 'Mostrar itens opcionais';
$string['or'] = 'OU';
$string['ownitemaddnote'] = 'Adicionar uma nota';
$string['ownitemnew'] = 'Adicione um item só seu';
$string['ownitemnote'] = 'Nota';
$string['ownitems'] = 'Meus itens';
$string['ownitems_desc'] = 'Só você vê estes itens. Eles não contam no seu progresso.';
$string['ownitemtext'] = 'Item';
$string['percent'] = 'Percentual de itens';
$string['percentcomplete'] = 'Itens obrigatórios';
$string['percentcompleteall'] = 'Todos os itens';
$string['pluginadministration'] = 'Administração do checklist';
$string['pluginname'] = 'Checklist';
$string['preview'] = 'Ver prévia';
$string['previewnotice'] = 'É isto que o aluno vê antes de começar. Aqui não dá para marcar nada.';
$string['privacy:metadata:checklist_check'] = 'Informações sobre quais itens de um checklist foram marcados pelo usuário (ou marcados por um professor para o usuário)';
$string['privacy:metadata:checklist_check:item'] = 'O ID do item do checklist que foi marcado';
$string['privacy:metadata:checklist_check:teacherid'] = 'O ID do professor que atualizou a situação deste item por último';
$string['privacy:metadata:checklist_check:teachermark'] = 'A situação que um professor atribuiu a este item para o usuário';
$string['privacy:metadata:checklist_check:teachertimestamp'] = 'Quando o professor atribuiu pela última vez uma situação a este item';
$string['privacy:metadata:checklist_check:userid'] = 'O ID do usuário que marcou o item (ou, se marcado por um professor, o usuário para quem foi marcado)';
$string['privacy:metadata:checklist_check:usertimestamp'] = 'Quando o usuário marcou o item pela última vez (0 se o item está desmarcado)';
$string['privacy:metadata:checklist_comment'] = 'Informações sobre comentários feitos por um professor sobre o progresso do usuário em um checklist';
$string['privacy:metadata:checklist_comment:commentby'] = 'O ID do usuário (professor) que fez este comentário';
$string['privacy:metadata:checklist_comment:itemid'] = 'O ID do item do checklist a que o comentário se refere';
$string['privacy:metadata:checklist_comment:text'] = 'O texto do comentário';
$string['privacy:metadata:checklist_comment:userid'] = 'O ID do usuário (estudante) a quem este comentário se refere';
$string['privacy:metadata:checklist_comment_student'] = 'Comentários feitos por um estudante em um checklist';
$string['privacy:metadata:checklist_comment_student:itemid'] = 'O ID do item do checklist a que o comentário se refere';
$string['privacy:metadata:checklist_comment_student:text'] = 'O texto do comentário';
$string['privacy:metadata:checklist_comment_student:timecreated'] = 'Quando o comentário foi feito';
$string['privacy:metadata:checklist_comment_student:timemodified'] = 'Quando o comentário foi alterado pela última vez';
$string['privacy:metadata:checklist_comment_student:usermodified'] = 'O ID do usuário (estudante) que fez este comentário';
$string['privacy:metadata:checklist_comp_notification'] = 'Registra quais usuários já concluíram todos os itens do checklist, para que os e-mails não sejam enviados de novo';
$string['privacy:metadata:checklist_comp_notification:checklistid'] = 'O ID do checklist';
$string['privacy:metadata:checklist_comp_notification:iscomplete'] = '1 para concluído e 0 para não concluído';
$string['privacy:metadata:checklist_comp_notification:timenotified'] = 'Quando foi enviado o último e-mail sobre a conclusão do checklist pelo usuário';
$string['privacy:metadata:checklist_comp_notification:userid'] = 'O ID do usuário que concluiu o checklist';
$string['privacy:metadata:checklist_item'] = 'Informações sobre itens particulares que o usuário adicionou ao checklist';
$string['privacy:metadata:checklist_item:checklist'] = 'O ID do checklist ao qual este item particular foi adicionado';
$string['privacy:metadata:checklist_item:displaytext'] = 'O texto do item particular do checklist';
$string['privacy:metadata:checklist_item:userid'] = 'O ID do usuário que criou este item particular (0 para itens criados por um professor e mostrados a todos)';
$string['progress'] = 'Progresso';
$string['progresscount'] = '{$a->done} de {$a->total}';
$string['progressoptional'] = 'Itens opcionais: {$a->done} de {$a->total}';
$string['progressoptionalconfirmed'] = '{$a->done} de {$a->total} itens opcionais confirmados';
$string['progressoptionaldone'] = '{$a->done} de {$a->total} itens opcionais feitos';
$string['progressrequiredconfirmed'] = '{$a->done} de {$a->total} itens obrigatórios confirmados';
$string['progressrequireddone'] = '{$a->done} de {$a->total} itens obrigatórios feitos';
$string['progresswaiting'] = '{$a} aguardando o professor';
$string['progressyourpart'] = 'Você fez a sua parte. Falta o professor confirmar.';
$string['removeauto'] = 'Remover itens de módulos do curso';
$string['report'] = 'Ver progresso';
$string['reporttablesummary'] = 'Tabela com os itens do checklist que cada estudante concluiu';
$string['requireditem'] = 'Este item é obrigatório e precisa ser concluído';
$string['resetchecklistprogress'] = 'Reiniciar o progresso do checklist e os itens dos usuários';
$string['savechecks'] = 'Salvar';
$string['showcolorchooser'] = 'Mostrar o seletor de cores';
$string['showcolorchooserdesc'] = 'Mostra o seletor de cores dos itens da lista em edit.php';
$string['showfulldetails'] = 'Mostrar detalhes completos';
$string['showhidechecked'] = 'Mostrar/ocultar os itens selecionados';
$string['showprogressbars'] = 'Mostrar barras de progresso';
$string['student_comment_created'] = 'Comentário do estudante criado';
$string['student_comment_updated'] = 'Comentário do estudante atualizado';
$string['student_comment_updated_desc'] = 'O usuário com id {$a->userid} atualizou um comentário no checklist com id de módulo do curso {$a->cmid} para o texto \'{$a->commenttext}\'';
$string['studentcomments'] = 'O usuário pode adicionar os próprios comentários aos itens';
$string['teacheralongsidecheck'] = 'Estudante e professor';
$string['teachercomments'] = 'Professores podem adicionar comentários';
$string['teacherdate'] = 'Data em que um professor atualizou este item pela última vez';
$string['teacheredit'] = 'Atualizações por';
$string['teacherid'] = 'O professor que atualizou esta marca por último';
$string['teachermarkno'] = 'O professor indica que você NÃO concluiu este item';
$string['teachermarkundecided'] = 'O professor ainda não marcou este item';
$string['teachermarkyes'] = 'O professor indica que você concluiu este item';
$string['teachernoteditcheck'] = 'Somente estudante';
$string['teacheroverwritecheck'] = 'Somente professor';
$string['theme'] = 'Tema de exibição do checklist';
$string['ticksautosave'] = 'Suas marcas são salvas na hora';
$string['ticksnotsaved'] = 'Não foi salvo. Verifique a conexão e marque de novo.';
$string['tickssaved'] = 'Salvo às {$a}';
$string['togglecolumn'] = 'Alternar coluna';
$string['toggledates'] = 'Mostrar/ocultar nomes e datas';
$string['togglerow'] = 'Alternar linha';
$string['unindentitem'] = 'Diminuir o recuo do item';
$string['updatecompletescore'] = 'Salvar notas de conclusão';
$string['updateitem'] = 'Atualizar';
$string['userdate'] = 'Data em que o usuário atualizou este item pela última vez';
$string['useritemsallowed'] = 'O usuário pode adicionar os próprios itens';
$string['useritemsdeleted'] = 'Itens dos usuários excluídos';
$string['view'] = 'Ver checklist';
$string['viewall'] = 'Ver todos os estudantes';
$string['viewallcancel'] = 'Cancelar';
$string['viewallsave'] = 'Salvar';
$string['viewsinglereport'] = 'Ver o progresso deste usuário';
$string['viewsingleupdate'] = 'Atualizar o progresso deste usuário';
$string['yesnooverride'] = 'Sim, sem permitir alteração';
$string['yesoverride'] = 'Sim, permitindo alteração';
