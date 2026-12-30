<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class SauvegardeController extends Controller
{
    public function index(): void
    {
        $this->requireRole('admin');
        $model = new SauvegardeModel();
        if ($this->isPost()) {
            $this->requireCsrf();
            try {
                Saisie::verifierMotDePasse();
                $action = Saisie::texte('format', 15);
                if ($action === 'restaurer') {
                    if (($_POST['confirmation_critique'] ?? '') !== '1') {
                        throw new InvalidArgumentException('Cochez la confirmation avant de restaurer la base.');
                    }
                    $copie = $model->restaurer($this->lireCopie());
                    $this->journalAudit('restauration_base', 'Restauration d’une copie JSON dans une base séparée.', 'sauvegarde');
                    $this->journalAudit('restauration_base', 'Copie restaurée dans la base ' . $copie . '.', 'base', null);
                    Session::set('derniere_copie', $copie);
                    Session::flash('success', 'Copie restaurée dans une base séparée.');
                    $this->redirect(View::url('sauvegarde'));
                }
                if (!in_array($action, ['sql','json'], true)) throw new InvalidArgumentException('Format inconnu.');
                $contenu = $action === 'sql' ? $model->exportSql() : json_encode($model->copie(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                $this->journalAudit('export_base', 'Sauvegarde téléchargée au format ' . strtoupper($action) . '.', 'base', null);
                header('Cache-Control: no-store');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="TDW_' . date('Ymd_His') . '.' . $action . '"');
                echo $contenu;
                return;
            } catch (InvalidArgumentException $e) {
                $this->journalAudit('sauvegarde_refusee', 'Échec d’une opération de sauvegarde : ' . substr($e->getMessage(), 0, 120), 'base', null);
                Session::flash('error', $e->getMessage());
            } catch (JsonException|PDOException $e) {
                Session::flash('error', 'Opération impossible. Vérifiez le format et les droits MySQL.');
            }
        }
        (new SauvegardeView())->render($this->buildPublicContext(), count($model->tables()));
    }

    private function lireCopie(): array
    {
        $f = $_FILES['copie'] ?? [];
        if (($f['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])
            || $f['size'] > Config::UPLOAD_MAX_BYTES || strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'json'
            || !in_array((new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']), ['application/json','text/plain'], true)) {
            throw new InvalidArgumentException('Sélectionnez une sauvegarde JSON de 5 Mo maximum.');
        }
        $data = json_decode(file_get_contents($f['tmp_name']), true, 8, JSON_THROW_ON_ERROR);
        if (!is_array($data)) throw new InvalidArgumentException('Copie non valide.');
        return $data;
    }
}
