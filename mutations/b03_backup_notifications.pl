my $old = <<'OLD';
            $compnotification->set_source_table('checklist_comp_notification', ['checklistid' => backup::VAR_PARENTID]);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "B03 did not match";
