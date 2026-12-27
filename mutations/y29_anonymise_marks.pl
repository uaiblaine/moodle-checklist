my $old = <<'OLD';
        $DB->set_field_select('checklist_check', 'teacherid', null, "item $itemsql AND teacherid $usersql", $params);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y29 did not match";
