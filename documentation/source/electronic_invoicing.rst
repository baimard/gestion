Facturation électronique et Factur-X
=====================================

Vue d'ensemble
--------------

Gestion génère des factures Factur-X au profil **EN 16931**. Un fichier
Factur-X contient une représentation PDF lisible et un XML CII structuré
embarqué dans le PDF.

Le XML peut également être exporté séparément. La génération et le
téléchargement restent disponibles sans fournisseur externe.

Préparer les données
--------------------

Avant la génération, vérifiez :

* le nom, l'adresse, le code postal et la ville du vendeur ;
* le numéro de TVA, l'IBAN et les identifiants SIRET/SIREN ;
* le nom, l'adresse, le code pays et les identifiants du client ;
* le numéro et les dates de facture ;
* le moyen de paiement ;
* les désignations, quantités, prix, taux et catégories de TVA ;
* le motif VATEX des lignes exonérées.

Les catégories reconnues sont ``S``, ``E``, ``Z``, ``O``, ``AE``, ``G`` et
``K``. Consultez :doc:`clients_products` pour leur signification.

Générer les fichiers
--------------------

Dans une facture ouverte :

**Générer la facture électronique (PDF+XML)**
   Produit et télécharge le PDF Factur-X, puis l'enregistre dans Nextcloud.

**Générer la partie électronique (XML)**
   Produit uniquement le XML CII EN 16931, utile pour contrôler ou transmettre
   la partie structurée.

En cas d'erreur, relisez le message affiché : Gestion refuse notamment les
codes de TVA inconnus et plusieurs motifs d'exonération ``E`` dans une même
facture.

Configurer Qonto
----------------

Le propriétaire configure le profil France dans **Mon entreprise** avec
l’identifiant API et la clé de son organisation Qonto. Un champ secret vide
conserve la clé enregistrée. Pour une facture France finalisée, **Envoyer via Qonto**, accessible depuis la fiche
ou le menu **Actions** de la liste des factures,
importe le Factur-X natif. Actualisez le statut pour suivre la transmission.

Dans **Banque → Facturation électronique**, deux onglets affichent la date
d’émission, le montant TTC, la devise et le statut des factures de Qonto.

* **Factures reçues** distingue les factures fournisseurs reçues sur le réseau
  des autres sources, dont les PDF déposés manuellement. Ouvrez la pièce
  jointe lorsqu’elle est disponible. Les avoirs sont affichés en négatif.
* **Factures émises** inclut les factures clients importées et les factures
  créées dans Qonto, hors brouillons. Consultez séparément le statut de la
  facture et sa transmission électronique. Une facture payée ou importée
  peut ne pas avoir de transmission confirmée.

Cliquez sur un en-tête pour trier toutes les pages. Le tri est mémorisé par
onglet. Un tiret indique un montant ou une date indisponible. Pour comparer
les montants, ouvrez **Statistiques → Factures électroniques**.

Seul le propriétaire de l’entreprise peut consulter ces données. La lecture
des opérations bancaires est indépendante. Pour consulter les mouvements,
activez-la dans les paramètres de l’entreprise puis ouvrez **Banque →
Opérations bancaires**. Choisissez le compte et le mois.

En cas de réponse perdue après la demande de transmission, utilisez
l’actualisation du statut. Gestion interroge la facture Qonto et ses événements
de cycle de vie. Si la situation reste indéterminée, vérifiez-la dans Qonto
avant toute intervention manuelle.

Historique, opérations et relevés Qonto
---------------------------------------

Sur une facture envoyée, cliquez sur **Actualiser le statut Qonto**, puis ouvrez
l’historique pour lire les événements datés et le motif d’un refus ou rejet
lorsque Qonto le communique.

Avec la lecture bancaire activée, le propriétaire peut ouvrir **Banque →
Opérations bancaires**, choisir le compte, le mois et le statut, puis ouvrir le
détail du mouvement. Les justificatifs et le détail de TVA dépendent des données
présentes dans Qonto. Dans **Facture client**, cherchez le numéro ou le client,
sélectionnez la facture et confirmez l’association. Un mouvement peut être lié à
une facture et une facture peut recevoir plusieurs mouvements. Le lien peut être
retiré dans le même écran. Seul Gestion conserve cette association. Le statut
de paiement de la facture reste géré séparément.

**Banque → Relevés bancaires** donne accès aux PDF émis par Qonto pour le
compte et le mois choisis. Le mois en cours peut ne pas avoir de relevé.
La sauvegarde globale chiffrée inclut les associations bancaires. L’export
portable d’une entreprise ne transporte pas ses associations bancaires.

Lien de paiement Qonto
----------------------

Depuis la fiche ou le menu d'actions de la liste des factures, ouvrez **Lien
de paiement Qonto**. Pour une facture France finalisée déjà importée par
Gestion, collez le lien de paiement créé pour cette facture depuis Qonto,
puis cliquez sur **Enregistrer**. Le lien peut ensuite être copié depuis la
fiche et la liste des factures. Pour le retirer de Gestion, videz le champ
et enregistrez.

L'activation du prestataire de paiement, la création du lien et le suivi de
son état se font dans Qonto. Vérifiez le lien et le montant dans Qonto avant
de le partager, en particulier après un paiement ou une annulation.

Suggestions de rapprochement
----------------------------

Dans le détail d'un crédit comptabilisé, Gestion peut proposer jusqu'à cinq
factures France finalisées, émises dans les 120 jours précédant le mouvement.
Les suggestions examinent les 50 factures récentes non associées. Le montant
TTC et la devise doivent correspondre exactement. Un numéro de facture
présent dans la référence bancaire ou le libellé remonte en tête.

Sélectionnez une proposition et cliquez sur **Associer la facture** pour
confirmer. La recherche manuelle reste disponible pour les versements
partiels, les factures plus anciennes et les autres cas. L'association est
enregistrée dans Gestion, où vous gérez aussi l'état du paiement.
