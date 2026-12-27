my $old = <<'OLD';
            $dbman->add_index($table, $index);
        }

        // The new index
OLD
chop $old;
my $new = <<'NEW';
        }

        // The new index
NEW
chop $new;
s/\Q$old\E/$new/ or die "U02 did not match";
