my $old = <<'OLD';
            $dbman->drop_index($table, $index);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "U04 did not match";
