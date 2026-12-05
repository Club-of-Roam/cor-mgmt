<?php

declare(strict_types=1);

namespace Cor\Mgmt\Domain;

/** Independent plain-text starting points for new events; never a runtime fallback. */
final class AutoResponseDefaults
{
    /** @return list<AutoResponseTemplate> */
    public static function all(): array
    {
        $messages = [
            'en' => [
                'team-creation' => ['Your team for %event_name%', "Hello %name%,\n\nYour team %team_name% has been created for %event_name%. Invite your teammates and check the participation requirements in your Team Dashboard:\n%link%\n\nSee you at %event_name%!"],
                'invitation' => ['Join %team_name% at %event_name%', "Hello,\n\n%inviter% invites you to join %team_name% at %event_name%. Open the following link and log in or create an account to accept:\n%link%\n\nYou can accept while registration is open and a place in the team is available. This invitation does not reserve a place. If you were not expecting it, you can ignore this message."],
                'invitation-accepted-inviter' => ['%invitee% has joined %team_name%', "Hello %name%,\n\n%invitee% has joined your team %team_name% for %event_name%. Check your team and the remaining participation requirements here:\n%link%"],
                'invitation-accepted-invitee' => ['Welcome to %team_name%', "Hello %name%,\n\nYou have joined %team_name% for %event_name%. Visit your Team Dashboard to review your details and participation requirements:\n%link%"],
                'publishable' => ['%team_name% is ready to choose a route', "Hello %name%,\n\nYour team %team_name% meets the participation requirements for %event_name%. Check your Team Dashboard to choose an available route:\n%link%\n\nMeeting the requirements does not reserve a route place."],
                'package-paid' => ['Participation fee received for %event_name%', "Hello %name%,\n\nYour participation fee for %event_name% has been confirmed. Check the remaining requirements for %team_name% in your Team Dashboard:\n%link%"],
                'waiver-reached' => ['Liability waiver received for %event_name%', "Hello %name%,\n\nYour liability waiver for %event_name% has been confirmed. Check the remaining requirements for %team_name% in your Team Dashboard:\n%link%"],
                'package-paid-revoked' => ['Participation fee confirmation changed for %event_name%', "Hello %name%,\n\nThe organizers have withdrawn your participation fee confirmation for %event_name%. This does not confirm a refund. Before race start this can make your team incomplete and release its route. Please check the current status and contact the organizers if needed:\n%link%"],
                'waiver-revoked' => ['Liability waiver confirmation changed for %event_name%', "Hello %name%,\n\nThe organizers have withdrawn your liability waiver confirmation for %event_name%. Before race start this can make your team incomplete and release its route. Please check the current status and contact the organizers if needed:\n%link%"],
            ],
            'de' => [
                'team-creation' => ['Dein Team für %event_name%', "Hallo %name%,\n\ndein Team %team_name% wurde für %event_name% angelegt. Lade deine Teammitglieder ein und prüfe die Teilnahmevoraussetzungen in deinem Team Dashboard:\n%link%\n\nWir sehen uns bei %event_name%!"],
                'invitation' => ['Einladung zu %team_name% bei %event_name%', "Hallo,\n\n%inviter% lädt dich in das Team %team_name% bei %event_name% ein. Öffne diesen Link und melde dich an oder erstelle ein Konto, um die Einladung anzunehmen:\n%link%\n\nDie Annahme ist während der offenen Anmeldung möglich, solange ein Mitgliedsplatz frei ist. Diese Einladung reserviert keinen Platz. Falls du sie nicht erwartet hast, kannst du diese Nachricht ignorieren."],
                'invitation-accepted-inviter' => ['%invitee% ist %team_name% beigetreten', "Hallo %name%,\n\n%invitee% ist deinem Team %team_name% für %event_name% beigetreten. Dein Team und die noch offenen Teilnahmevoraussetzungen findest du hier:\n%link%"],
                'invitation-accepted-invitee' => ['Willkommen bei %team_name%', "Hallo %name%,\n\ndu bist dem Team %team_name% für %event_name% beigetreten. Prüfe deine Angaben und die Teilnahmevoraussetzungen im Team Dashboard:\n%link%"],
                'publishable' => ['%team_name% ist bereit für die Routenwahl', "Hallo %name%,\n\ndein Team %team_name% erfüllt die Teilnahmevoraussetzungen für %event_name%. Im Team Dashboard kannst du eine verfügbare Route auswählen:\n%link%\n\nErfüllte Voraussetzungen reservieren noch keinen Routenplatz."],
                'package-paid' => ['Teilnahmegebühr für %event_name% bestätigt', "Hallo %name%,\n\ndeine Teilnahmegebühr für %event_name% wurde bestätigt. Die übrigen Voraussetzungen für %team_name% findest du im Team Dashboard:\n%link%"],
                'waiver-reached' => ['Haftungsverzicht für %event_name% bestätigt', "Hallo %name%,\n\ndein Haftungsverzicht für %event_name% wurde bestätigt. Die übrigen Voraussetzungen für %team_name% findest du im Team Dashboard:\n%link%"],
                'package-paid-revoked' => ['Bestätigung der Teilnahmegebühr für %event_name% geändert', "Hallo %name%,\n\ndie Organisation hat die Bestätigung deiner Teilnahmegebühr für %event_name% zurückgenommen. Dies bestätigt keine Rückzahlung. Vor Rennstart kann dein Team dadurch unvollständig und seine Route freigegeben werden. Prüfe den aktuellen Stand und kontaktiere bei Fragen die Organisation:\n%link%"],
                'waiver-revoked' => ['Bestätigung des Haftungsverzichts für %event_name% geändert', "Hallo %name%,\n\ndie Organisation hat die Bestätigung deines Haftungsverzichts für %event_name% zurückgenommen. Vor Rennstart kann dein Team dadurch unvollständig und seine Route freigegeben werden. Prüfe den aktuellen Stand und kontaktiere bei Fragen die Organisation:\n%link%"],
            ],
        ];
        $phaseMessages = [
            'en' => [
                'registration-closed-recoverable' => ['Registration has closed for %event_name%', "Hello %name%,\n\nRegistration for %event_name% is now closed. Your team %team_name% has enough members, but some participation requirements were still missing at the deadline. You can still update your personal details; the organizers confirm fees and waivers. Please review these steps before the race starts:\n%requirements%\n\nAsk your teammates to check their own Homework as well. You can no longer rename the team, create or accept invitations. Check the current status and any available route selection here:\n%link%\n\nContact the organizers if you need help. This message does not reserve a place or confirm participation."],
                'registration-closed-incomplete' => ['Your team after registration closed for %event_name%', "Hello %name%,\n\nRegistration for %event_name% has closed. At the deadline your team %team_name% did not have a valid complete membership. Invitations can no longer be accepted, so the regular registration process cannot resolve this now. You can still update your personal profile. Contact the organizers to discuss your situation:\n%link%\n\nThis message does not make an administrative decision about your team."],
                'race-start-ready' => ['%event_name% is starting!', "Hello %name%,\n\nThe race has started! Your team %team_name% had complete registration and a starting route recorded at race start. Follow the event instructions and check your Team Dashboard:\n%link%\n\nHave a great journey!"],
                'race-start-route-missing' => ['Please contact the organizers before starting %event_name%', "Hello %name%,\n\n%event_name% has started. Your team %team_name% had completed the participation requirements, but no valid starting route was recorded. Please contact the organizers before setting off. This message is not a start authorization. Your recorded team status is here:\n%link%"],
                'race-start-incomplete' => ['Your registration for %event_name%', "Hello %name%,\n\n%event_name% has started. Unfortunately your team %team_name% had not completed registration in time. Regular completion and invitation acceptance are no longer available. Please contact the organizers if you have questions about your situation:\n%link%\n\nThank you for your interest in taking part."],
            ],
            'de' => [
                'registration-closed-recoverable' => ['Anmeldung für %event_name% geschlossen', "Hallo %name%,\n\ndie Anmeldung für %event_name% ist geschlossen. Dein Team %team_name% hat genügend Mitglieder, zum Anmeldeschluss fehlten aber noch Teilnahmevoraussetzungen. Du kannst weiterhin deine persönlichen Angaben ergänzen; Gebühren und Haftungsverzicht bestätigt die Organisation. Prüfe vor Rennstart diese Schritte:\n%requirements%\n\nBitte auch deine Teammitglieder, ihre eigenen Homework-Aufgaben zu prüfen. Teamname und Einladungen können nicht mehr geändert beziehungsweise angenommen werden. Den aktuellen Status und eine gegebenenfalls verfügbare Routenwahl findest du hier:\n%link%\n\nBei Fragen wende dich an die Organisation. Diese Nachricht reserviert keinen Platz und bestätigt keine Teilnahme."],
                'registration-closed-incomplete' => ['Dein Team nach dem Anmeldeschluss für %event_name%', "Hallo %name%,\n\ndie Anmeldung für %event_name% ist geschlossen. Zum Anmeldeschluss hatte dein Team %team_name% keine gültige vollständige Mitgliederbesetzung. Einladungen können nicht mehr angenommen werden; der reguläre Anmeldeweg kann das jetzt nicht mehr lösen. Dein persönliches Profil kannst du weiter bearbeiten. Bitte besprich deine Situation mit der Organisation:\n%link%\n\nDiese Nachricht ist keine administrative Entscheidung über dein Team."],
                'race-start-ready' => ['%event_name% startet!', "Hallo %name%,\n\ndas Rennen hat begonnen! Dein Team %team_name% war bei Rennstart vollständig angemeldet und einer Startroute zugeordnet. Beachte die Eventhinweise und schau in dein Team Dashboard:\n%link%\n\nWir wünschen euch eine gute Reise!"],
                'race-start-route-missing' => ['Bitte vor dem Start von %event_name% die Organisation kontaktieren', "Hallo %name%,\n\n%event_name% hat begonnen. Dein Team %team_name% hatte die Teilnahmevoraussetzungen erfüllt, aber keine gültige Startroute war hinterlegt. Bitte kontaktiere vor dem Losfahren die Organisation. Diese Nachricht ist keine Startfreigabe. Deinen hinterlegten Teamstatus findest du hier:\n%link%"],
                'race-start-incomplete' => ['Deine Anmeldung für %event_name%', "Hallo %name%,\n\n%event_name% hat begonnen. Leider war dein Team %team_name% nicht rechtzeitig vollständig angemeldet. Der reguläre Abschluss der Anmeldung und die Annahme von Einladungen sind jetzt nicht mehr möglich. Bei Fragen zu eurer Situation wendet euch bitte an die Organisation:\n%link%\n\nVielen Dank für euer Interesse an der Teilnahme."],
            ],
        ];
        foreach ($phaseMessages as $language => $actions) {
            $messages[$language] += $actions;
        }
        $templates = [];
        foreach ($messages as $language => $actions) {
            foreach ($actions as $action => [$subject, $message]) {
                $templates[] = new AutoResponseTemplate($action, $language, true, $subject, $message);
            }
        }
        return $templates;
    }
}
