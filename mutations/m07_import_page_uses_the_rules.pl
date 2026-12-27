my $old = <<'OLD';
$chk->import_item($line, $position++);
OLD
chop $old;
my $new = <<'NEW';
$DB->insert_record('checklist_item', ['checklist' => $checklist->id, 'userid' => 0, 'displaytext' => trim($line->displaytext), 'position' => $position++, 'linkcourseid' => $line->linkcourseid ?: null]);
NEW
chop $new;
s/\Q$old\E/$new/ or die "M07 did not match";
