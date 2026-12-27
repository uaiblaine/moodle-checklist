my $old = <<'OLD';
            $DB->update_record('checklist_check', $kept);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "J06 did not match";
